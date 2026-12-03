<?php

use App\Models\Question;
use App\Models\QuestionChoice;
use Database\Seeders\QuestionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the bundled question bank seeds 20 static drafts, 3 historical templates and 92 choices', function () {
    $this->seed(QuestionSeeder::class);

    expect(Question::where('is_dynamic', false)->count())->toBe(20)
        ->and(Question::where('is_dynamic', true)->count())->toBe(3)
        ->and(Question::active()->count())->toBe(0)
        ->and(QuestionChoice::count())->toBe(92);
});
