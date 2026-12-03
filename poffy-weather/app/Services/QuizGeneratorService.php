<?php

namespace App\Services;

use App\Models\Location;
use App\Models\Question;
use Illuminate\Support\Collection;
use RuntimeException;

class QuizGeneratorService
{
    public function __construct(
        protected QuestionAllocationService $allocation
    ) {}

    public function generate(
        Location $location,
        array $previousQuestionIds = [],
        bool $includeDrafts = false
    ): Collection {
        $distribution = $this->allocation
            ->allocate($location);

        $selected = collect();

        $available = Question::query()
            ->when(
                !$includeDrafts,
                fn ($query) => $query->active()
            )
            ->with('choices')
            ->get()
            ->filter(fn ($question) =>
                $question->choices->count() === 4 &&
                $question->choices
                    ->where('is_correct', true)
                    ->count() === 1
            );

        if ($available->count() < 10) {
            throw new RuntimeException(
                'Not enough eligible questions.'
            );
        }

        foreach ($distribution as $category => $count) {
            $pool = $available
                ->where('category', $category);

            $unseen = $pool
                ->whereNotIn('id', $previousQuestionIds)
                ->shuffle()
                ->take($count);

            $selected = $selected->concat($unseen);

            $shortage = $count - $unseen->count();

            if ($shortage > 0) {
                $fallback = $pool
                    ->whereNotIn(
                        'id',
                        $selected->pluck('id')->all()
                    )
                    ->shuffle()
                    ->take($shortage);

                $selected = $selected->concat($fallback);
            }
        }

        if ($selected->count() < 10) {
            $remaining = $available
                ->whereNotIn(
                    'id',
                    $selected->pluck('id')->all()
                );

            $unseen = $remaining
                ->whereNotIn('id', $previousQuestionIds)
                ->shuffle()
                ->take(10 - $selected->count());

            $selected = $selected->concat($unseen);
        }

        if ($selected->count() < 10) {
            $fallback = $available
                ->whereNotIn(
                    'id',
                    $selected->pluck('id')->all()
                )
                ->shuffle()
                ->take(10 - $selected->count());

            $selected = $selected->concat($fallback);
        }

        return $selected
            ->shuffle()
            ->values()
            ->map(function ($question) {
                return [
                    'id' => $question->id,
                    'code' => $question->code,
                    'category' => $question->category,
                    'difficulty' => $question->difficulty,
                    'scenario' => $question->scenario,

                    'choices' => $question->choices
                        ->shuffle()
                        ->values()
                        ->map(fn ($choice) => [
                            'id' => $choice->id,
                            'text' => $choice->choice_text,
                        ])
                        ->all(),
                ];
            });
    }
}
