<?php

use App\Models\Question;
use App\Models\QuestionChoice;
use Database\Seeders\QuestionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the bundled question bank seeds 16 historical templates and 64 choices without static practice questions', function () {
    $this->seed(QuestionSeeder::class);

    expect(Question::where('is_dynamic', false)->count())->toBe(0)
        ->and(Question::where('is_dynamic', true)->count())->toBe(16)
        ->and(Question::active()->count())->toBe(16)
        ->and(QuestionChoice::count())->toBe(64);
});

test('reseeding retires removed practice questions while keeping saved references valid', function () {
    $legacy = Question::create([
        'code' => 'LEGACY-STATIC', 'category' => 'general', 'difficulty' => 'easy',
        'scenario' => 'Old practice question.', 'explanation' => 'Old explanation.',
        'is_active' => true, 'is_dynamic' => false,
    ]);
    $this->seed(QuestionSeeder::class);

    expect($legacy->fresh()->is_active)->toBeFalse()
        ->and(Question::active()->where('is_dynamic', false)->count())->toBe(0)
        ->and(Question::active()->count())->toBe(16);
});
