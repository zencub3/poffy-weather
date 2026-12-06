<?php

use App\Models\Location;
use App\Models\Question;
use App\Models\QuizAttempt;
use App\Services\QuizAttemptService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    fakePoffyCurrentWeather();
    $this->location = Location::create([
        'psgc_code' => '0201504000',
        'name' => 'Aparri',
        'province' => 'Cagayan',
        'latitude' => 18.3566,
        'longitude' => 121.6406,
    ]);

    $this->location->weatherRecords()->create([
        'date' => '2025-01-01',
        'temperature_max' => 35,
        'temperature_min' => 24,
        'precipitation' => 60,
        'wind_gusts_max' => 45,
    ]);

    foreach ([
        'heat',
        'rainfall',
        'strong_wind',
        'general',
    ] as $category) {
        for ($i = 1; $i <= 20; $i++) {
            $question = Question::create([
                'code' => $category.'-'.$i,
                'category' => $category,
                'difficulty' => 'medium',
                'scenario' => "Test question {$category} {$i}",
                'explanation' => 'Test explanation.',
                'source_url' => 'https://example.com',
                'is_active' => true,
                'is_dynamic' => true,
                'weather_variable' => 'temperature_max',
            ]);

            $question->choices()->createMany([
                [
                    'choice_text' => 'Correct',
                    'is_correct' => true,
                ],
                [
                    'choice_text' => 'Incorrect 1',
                    'is_correct' => false,
                ],
                [
                    'choice_text' => 'Incorrect 2',
                    'is_correct' => false,
                ],
                [
                    'choice_text' => 'Incorrect 3',
                    'is_correct' => false,
                ],
            ]);
        }
    }

    $this->player = (string) Str::uuid();

    $this->service = app(
        QuizAttemptService::class
    );
});

test('quiz attempts are saved with ten questions', function () {
    $attempt = $this->service->start(
        $this->location,
        $this->player
    );

    expect($attempt->questions)->toHaveCount(10);

    $this->assertDatabaseCount('quiz_attempts', 1);

    $this->assertDatabaseCount(
        'quiz_attempt_questions',
        10
    );
});

test('restoring an attempt preserves question and answer order', function () {
    $attempt = $this->service->start(
        $this->location,
        $this->player
    );

    $restored = $this->service->findOwnedAttempt(
        $attempt->uuid,
        $this->player
    );

    expect(
        $restored->questions->pluck('question_code')->all()
    )->toBe(
        $attempt->questions->pluck('question_code')->all()
    );

    expect(
        $restored->questions->pluck('choices')->all()
    )->toBe(
        $attempt->questions->pluck('choices')->all()
    );
});

test('replaying creates a different quiz attempt', function () {
    $first = $this->service->start(
        $this->location,
        $this->player
    );

    $second = $this->service->start(
        $this->location,
        $this->player
    );

    expect($second->uuid)->not->toBe($first->uuid);

    expect($first->fresh()->status)
        ->toBe('abandoned');

    expect(QuizAttempt::count())->toBe(2);
});

test('replay avoids previously assigned questions', function () {
    $first = $this->service->start(
        $this->location,
        $this->player
    );

    $second = $this->service->start(
        $this->location,
        $this->player
    );

    expect(
        $first->questions->whereNotNull('question_id')->pluck('question_code')
            ->intersect(
                $second->questions->whereNotNull('question_id')->pluck('question_code')
            )
    )->toBeEmpty();
});

test('players cannot retrieve another players attempt', function () {
    $attempt = $this->service->start(
        $this->location,
        $this->player
    );

    expect(fn () => $this->service->findOwnedAttempt(
        $attempt->uuid,
        (string) Str::uuid()
    ))->toThrow(ModelNotFoundException::class);
});

test('question snapshots survive question bank edits', function () {
    $attempt = $this->service->start(
        $this->location,
        $this->player
    );

    $snapshot = $attempt->questions->first();

    $originalScenario = $snapshot->scenario;

    Question::findOrFail(
        $snapshot->question_id
    )->update([
        'scenario' => 'Updated question text.',
    ]);

    expect($snapshot->fresh()->scenario)
        ->toBe($originalScenario);
});

test('correct answers are hidden from serialized snapshots', function () {
    $attempt = $this->service->start(
        $this->location,
        $this->player
    );

    $question = $attempt->questions
        ->first()
        ->toArray();

    expect($question)
        ->not->toHaveKey('correct_choice_index')
        ->not->toHaveKey('explanation')
        ->not->toHaveKey('is_correct');
});

test('current attempt can be retrieved', function () {
    $attempt = $this->service->start(
        $this->location,
        $this->player
    );

    $current = $this->service->currentAttempt(
        $this->player
    );

    expect($current->uuid)->toBe($attempt->uuid);
});
