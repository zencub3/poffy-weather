<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuizAttempt extends Model
{
    use HasFactory;

    public const MODE_MIXED = 'solo';

    public const MODE_CURRENT = 'current';

    protected $fillable = [
        'uuid',
        'player_token',
        'location_id',
        'mode',
        'status',
        'total_questions',
        'correct_answers',
        'score',
        'started_at',
        'completed_at',
    ];

    protected $hidden = [
        'player_token',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'total_questions' => 'integer',
            'correct_answers' => 'integer',
            'score' => 'integer',
        ];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(QuizAttemptQuestion::class)
            ->orderBy('position');
    }

    public function earnedPoints(): int
    {
        return $this->questions->whereNotNull('answered_at')->sum(fn ($question) => $question->pointsForChoice($question->selected_choice_index));
    }

    public function possiblePoints(): int
    {
        return $this->questions->sum(fn ($question) => $question->maximumPoints());
    }

    public function isExpired(): bool
    {
        return $this->status === 'in_progress' && $this->started_at->timezone('Asia/Manila')->toDateString() !== now('Asia/Manila')->toDateString();
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }
}
