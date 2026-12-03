<?php

namespace App\Services;

use App\Models\Location;
use App\Models\Question;
use App\Models\QuizAttempt;
use App\Models\QuizAttemptQuestion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class QuizAttemptService
{
    public function __construct(
        protected QuizGeneratorService $generator
    ) {}

    public function playerToken(): string
    {
        if (!session()->has('poffy_player_token')) {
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
        bool $includeDrafts = false
    ): QuizAttempt {
        $history = $this->questionHistory(
            $playerToken
        );

        $generated = $this->generator->generateForAttempt(
            $location,
            $history,
            $includeDrafts
        );

        if ($generated->count() !== 10) {
            throw new RuntimeException(
                'A quiz must contain exactly ten questions.'
            );
        }

        return DB::transaction(function () use (
            $location,
            $playerToken,
            $generated
        ) {
            QuizAttempt::where(
                'player_token',
                $playerToken
            )
                ->where('mode', 'solo')
                ->where('status', 'in_progress')
                ->update([
                    'status' => 'abandoned',
                ]);

            $attempt = QuizAttempt::create([
                'uuid' => (string) Str::uuid(),
                'player_token' => $playerToken,
                'location_id' => $location->id,
                'mode' => 'solo',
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
                $original = $questions->get(
                    $item['id']
                );

                if (!$original) {
                    throw new RuntimeException(
                        'Original question not found.'
                    );
                }

                $choices = [];
                $correctIndex = null;

                foreach ($item['choices'] as $i => $choice) {
                    $originalChoice = $original->choices
                        ->firstWhere('id', $choice['id']);

                    if (!$originalChoice) {
                        throw new RuntimeException(
                            'Invalid question choice.'
                        );
                    }

                    $choices[] = $choice['text'];

                    if ($originalChoice->is_correct) {
                        $correctIndex = $i;
                    }
                }

                if ($correctIndex === null) {
                    throw new RuntimeException(
                        'Correct answer not found.'
                    );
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
                    'correct_choice_index' => $correctIndex,
                ]);
            }

            return $attempt->load('questions');
        });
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
            ->where('player_token', $playerToken)
            ->where('mode', 'solo')
            ->where('status', 'in_progress')
            ->latest('id')
            ->with('questions')
            ->first();
    }
}
