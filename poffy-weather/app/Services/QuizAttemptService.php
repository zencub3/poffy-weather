<?php

namespace App\Services;

use App\Models\Location;
use App\Models\Question;
use App\Models\QuizAttempt;
use App\Models\QuizAttemptQuestion;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class QuizAttemptService
{
    public function __construct(
        protected QuizGeneratorService $generator,
        protected CurrentWeatherQuizService $currentWeather,
        protected ChoicePointsService $points,
    ) {}

    public function playerToken(): string
    {
        if (! session()->has('poffy_player_token')) {
            session()->put(
                'poffy_player_token',
                (string) Str::uuid()
            );
        }

        return session()->get('poffy_player_token');
    }

    public function questionHistory(
        string $playerToken
    ): array {
        return QuizAttemptQuestion::query()
            ->whereHas(
                'attempt',
                fn ($query) => $query->where(
                    'player_token',
                    $playerToken
                )
            )
            ->whereNotNull('question_id')
            ->latest('id')
            ->limit(200)
            ->pluck('question_id')
            ->unique()
            ->values()
            ->all();
    }

    public function start(
        Location $location,
        string $playerToken,
        bool $includeDrafts = false,
        string $mode = QuizAttempt::MODE_MIXED,
    ): QuizAttempt {
        // Resolve external data before replacing any saved round or opening a write transaction.
        $generated = $mode === QuizAttempt::MODE_CURRENT
            ? $this->currentWeather->generate($location, currentOnly: true)
            : $this->mixedQuestions($location, $playerToken, $includeDrafts);

        if ($generated->count() !== 10) {
            throw new RuntimeException(
                'A quiz must contain exactly ten questions.'
            );
        }

        return DB::transaction(function () use (
            $location,
            $playerToken,
            $generated,
            $mode,
        ) {
            QuizAttempt::where(
                'player_token',
                $playerToken
            )
                ->whereIn('mode', [QuizAttempt::MODE_MIXED, QuizAttempt::MODE_CURRENT])
                ->where('status', 'in_progress')
                ->update([
                    'status' => 'abandoned',
                ]);

            $attempt = QuizAttempt::create([
                'uuid' => (string) Str::uuid(),
                'player_token' => $playerToken,
                'location_id' => $location->id,
                'mode' => $mode,
                'status' => 'in_progress',
                'total_questions' => 10,
                'correct_answers' => 0,
                'score' => 0,
                'started_at' => now(),
            ]);

            $questions = Question::with('choices')
                ->whereIn(
                    'id',
                    $generated->pluck('id')
                )
                ->get()
                ->keyBy('id');

            foreach ($generated as $index => $item) {
                if ($item['id'] === null) {
                    $attempt->questions()->create([
                        'question_id' => null, 'question_code' => $item['code'], 'position' => $index + 1,
                        'category' => $item['category'], 'difficulty' => $item['difficulty'],
                        'scenario' => $item['scenario'], 'explanation' => $item['explanation'],
                        'source_url' => $item['source_url'], 'choices' => array_column($item['choices'], 'text'),
                        'correct_choice_index' => $item['correct_index'],
                        'choice_points' => $this->points->assign($item['closeness']),
                        'weather_context' => $item['weather_context'] + ['answer_closeness' => $item['closeness']],
                    ]);

                    continue;
                }
                $original = $questions->get(
                    $item['id']
                );

                if (! $original) {
                    throw new RuntimeException(
                        'Original question not found.'
                    );
                }

                $choices = [];
                $closeness = [];
                $correctIndex = null;

                foreach ($item['choices'] as $i => $choice) {
                    $originalChoice = $original->choices
                        ->firstWhere('id', $choice['id']);

                    if (! $originalChoice) {
                        throw new RuntimeException(
                            'Invalid question choice.'
                        );
                    }

                    $choices[] = $choice['text'];
                    $closeness[] = $originalChoice->is_correct ? 100 : ($originalChoice->closeness ?? 0);

                    if ($originalChoice->is_correct) {
                        $correctIndex = $i;
                    }
                }

                if ($correctIndex === null) {
                    throw new RuntimeException(
                        'Correct answer not found.'
                    );
                }

                $numbers = [];
                foreach ($choices as $text) {
                    if (! preg_match('/^(-?\d+(?:\.\d+)?)\s*°C$/u', $text, $match)) {
                        $numbers = [];
                        break;
                    }
                    $numbers[] = (float) $match[1];
                }
                if (count($numbers) === 4) {
                    $closeness = $this->points->numerical($numbers, $correctIndex);
                }

                $attempt->questions()->create([
                    'question_id' => $original->id,
                    'question_code' => $original->code,
                    'position' => $index + 1,
                    'category' => $original->category,
                    'difficulty' => $original->difficulty,
                    'scenario' => $item['scenario'],
                    'explanation' => $item['explanation'],
                    'source_url' => $original->source_url,
                    'choices' => $choices,
                    'choice_points' => $this->points->assign($closeness),
                    'weather_context' => ['kind' => 'historical', 'date' => $item['weather_date'], 'answer_closeness' => $closeness],
                    'correct_choice_index' => $correctIndex,
                ]);
            }

            return $attempt->load('questions');
        });
    }

    private function mixedQuestions(Location $location, string $playerToken, bool $includeDrafts): Collection
    {
        $history = $this->questionHistory($playerToken);
        $generated = $this->generator->generateForAttempt($location, $history, $includeDrafts);
        $candidates = $generated->sortBy(fn ($item) => in_array($item['id'], $history, true) ? 1 : 0)->values();
        $unseen = $candidates->whereNotIn('id', $history);

        if ($unseen->count() >= 7) {
            $candidates = $unseen->values();
        }

        $historical = collect();
        foreach (['easy' => 2, 'medium' => 3, 'hard' => 2] as $difficulty => $target) {
            $historical = $historical->concat($candidates->where('difficulty', $difficulty)->take($target));
        }

        $historical = $historical->concat($candidates->whereNotIn('id', $historical->pluck('id')->all())->take(7 - $historical->count()));

        return $historical->shuffle()->concat($this->currentWeather->generate($location))->values();
    }

    public function findOwnedAttempt(
        string $uuid,
        string $playerToken
    ): QuizAttempt {
        return QuizAttempt::query()
            ->where('uuid', $uuid)
            ->where('player_token', $playerToken)
            ->with('questions')
            ->firstOrFail();
    }

    public function currentAttempt(
        string $playerToken
    ): ?QuizAttempt {
        return QuizAttempt::query()
            ->where('started_at', '>=', now('Asia/Manila')->startOfDay()->utc())
            ->where('player_token', $playerToken)
            ->whereIn('mode', [QuizAttempt::MODE_MIXED, QuizAttempt::MODE_CURRENT])
            ->where('status', 'in_progress')
            ->latest('id')
            ->with('questions')
            ->first();
    }
}
