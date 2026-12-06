<?php

namespace App\Services;

use App\Models\QuizAttempt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuizScoringService
{
    public function answer(QuizAttempt $attempt, int $questionId, int $choice): QuizAttempt
    {
        return DB::transaction(function () use ($attempt, $questionId, $choice) {
            // Take the write lock before reading progress, including on SQLite.
            QuizAttempt::query()->whereKey($attempt->id)
                ->where('status', 'in_progress')
                ->toBase()
                ->update(['status' => 'in_progress']);

            $attempt->refresh();
            $question = $attempt->questions->firstWhere('answered_at', null);

            if ($attempt->status !== 'in_progress' || $attempt->isExpired() || $question?->id !== $questionId) {
                throw ValidationException::withMessages([
                    'answer' => 'This question is no longer current. Check your saved progress and try again.',
                ])->redirectTo(route('quiz.show', $attempt->uuid));
            }

            if (! array_key_exists($choice, $question->choices)) {
                throw ValidationException::withMessages([
                    'answer' => 'Choose one of the answers shown.',
                ])->redirectTo(route('quiz.show', $attempt->uuid));
            }

            $answeredAt = now();
            $question->update([
                'selected_choice_index' => $choice,
                'is_correct' => $choice === $question->correct_choice_index,
                'answered_at' => $answeredAt,
            ]);

            $correct = $attempt->questions->whereStrict('is_correct', true)->count();
            $completed = $attempt->questions->whereNotNull('answered_at')->count() === $attempt->total_questions;

            $attempt->update([
                'correct_answers' => $correct,
                'score' => (int) floor($attempt->earnedPoints() * 100 / max(1, $attempt->possiblePoints())),
                'status' => $completed ? 'completed' : 'in_progress',
                'completed_at' => $completed ? $answeredAt : null,
            ]);

            return $attempt;
        }, attempts: 5);
    }

    public function rank(int $score): string
    {
        return match (true) {
            $score === 100 => 'Aaron Clerf',
            $score >= 80 => 'Weather Guardian',
            $score >= 60 => 'Weather Explorer',
            $score >= 40 => 'Curious Kitten',
            default => 'Little Learner',
        };
    }
}
