<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class Question extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'category',
        'difficulty',
        'scenario',
        'explanation',
        'source_url',
        'is_active',
        'is_dynamic',
        'weather_variable',
        'minimum_value',
        'maximum_value',
    ];

    protected function casts(): array
{
    return [
        'is_active' => 'boolean',
        'is_dynamic' => 'boolean',
        'minimum_value' => 'float',
        'maximum_value' => 'float',
    ];
}

    public function choices(): HasMany
    {
        return $this->hasMany(QuestionChoice::class);
    }

    public function scopeActive(
        Builder $query
    ): Builder {
        return $query->where('is_active', true);
    }

    public function scopeCategory(
        Builder $query,
        string $category
    ): Builder {
        return $query->where('category', $category);
    }
}
