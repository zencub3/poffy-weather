<?php

namespace App\Services;

use App\Exceptions\InsufficientQuizQuestions;
use App\Exceptions\NoEligibleWeatherRecord;
use App\Models\Location;
use App\Models\Question;
use Illuminate\Support\Collection;

class QuizGeneratorService
{
    public function __construct(
        protected QuestionAllocationService $allocation,
        protected DynamicQuestionService $dynamic
    ) {}

    public function generate(
        Location $location,
        array $previousQuestionIds = [],
        bool $includeDrafts = false
    ): Collection {
        return $this->generateForAttempt(
            $location,
            $previousQuestionIds,
            $includeDrafts
        )->map(function ($question) {
            unset(
                $question['explanation'],
                $question['weather_date']
            );

            return $question;
        });
    }

    public function generateForAttempt(
        Location $location,
        array $previousQuestionIds = [],
        bool $includeDrafts = false
    ): Collection {
        $distribution = $this->allocation
            ->allocate($location);

        $available = Question::query()
            ->where('is_dynamic', true)
            ->when(
                ! $includeDrafts,
                fn ($query) => $query->active()
            )
            ->with('choices')
            ->get()
            ->filter(fn ($question) => $question->choices->count() === 4 &&
                $question->choices
                    ->where('is_correct', true)
                    ->count() === 1
            );

        $eligible = collect();

        foreach ($available as $question) {
            try {
                $rendered = $this->dynamic->render(
                    $question,
                    $location
                );

                $eligible->push([
                    'id' => $question->id,
                    'code' => $question->code,
                    'category' => $question->category,
                    'difficulty' => $question->difficulty,
                    'scenario' => $rendered['scenario'],
                    'explanation' => $rendered['explanation'],
                    'weather_date' => $rendered['weather_date'],

                    'choices' => $question->choices
                        ->shuffle()
                        ->values()
                        ->map(fn ($choice) => [
                            'id' => $choice->id,
                            'text' => $rendered['choices'][$choice->id],
                        ])
                        ->all(),
                ]);

            } catch (NoEligibleWeatherRecord $e) {
                continue;
            }
        }

        if ($eligible->count() < 10) {
            throw new InsufficientQuizQuestions(
                'Not enough eligible questions.'
            );
        }

        $selected = collect();

        $unseen = $eligible
            ->whereNotIn('id', $previousQuestionIds)
            ->shuffle();

        // First: select unseen questions by category.

        foreach ($distribution as $category => $count) {
            $selected = $selected->concat(
                $unseen
                    ->where('category', $category)
                    ->take($count)
            );
        }

        // Second: prioritize any remaining unseen questions.

        if ($selected->count() < 10) {
            $selected = $selected->concat(
                $unseen
                    ->whereNotIn(
                        'id',
                        $selected->pluck('id')->all()
                    )
                    ->take(10 - $selected->count())
            );
        }

        // Third: prepare previously encountered questions.
        // Older questions receive higher priority.

        $historyOrder = array_flip(
            $previousQuestionIds
        );

        $seen = $eligible
            ->whereIn('id', $previousQuestionIds)
            ->shuffle()
            ->sortByDesc(fn ($question) => $historyOrder[$question['id']] ?? -1
            )
            ->values();

        // Fourth: fill remaining category shortages.

        foreach ($distribution as $category => $count) {
            if ($selected->count() >= 10) {
                break;
            }

            $current = $selected
                ->where('category', $category)
                ->count();

            $shortage = max(0, $count - $current);

            $selected = $selected->concat(
                $seen
                    ->where('category', $category)
                    ->whereNotIn(
                        'id',
                        $selected->pluck('id')->all()
                    )
                    ->take(min(
                        $shortage,
                        10 - $selected->count()
                    ))
            );
        }

        // Finally: fill any remaining slots.

        if ($selected->count() < 10) {
            $selected = $selected->concat(
                $seen
                    ->whereNotIn(
                        'id',
                        $selected->pluck('id')->all()
                    )
                    ->take(10 - $selected->count())
            );
        }

        return $selected
            ->shuffle()
            ->values();
    }
}
