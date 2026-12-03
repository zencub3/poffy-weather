<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuizAttemptQuestion extends Model
{
    protected $fillable = [
        'quiz_attempt_id',
        'question_id',
        'question_code',
        'position',
        'category',
        'difficulty',
        'scenario',
        'explanation',
        'source_url',
        'choices',
        'correct_choice_index',
        'selected_choice_index',
        'is_correct',
        'answered_at',
    ];

    protected $hidden = [
        'correct_choice_index',
        'explanation',
        'is_correct',
    ];

    protected function casts(): array
    {
        return [
            'choices' => 'array',
            'position' => 'integer',
            'correct_choice_index' => 'integer',
            'selected_choice_index' => 'integer',
            'is_correct' => 'boolean',
            'answered_at' => 'datetime',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(
            QuizAttempt::class,
            'quiz_attempt_id'
        );
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
}
