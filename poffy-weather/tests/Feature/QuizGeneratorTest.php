<?php

use App\Exceptions\InsufficientQuizQuestions;
use App\Models\Location;
use App\Models\Question;
use App\Services\QuizGeneratorService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->location = Location::create([
        'psgc_code' => '0201504000',
        'name' => 'Aparri',
        'province' => 'Cagayan',
        'latitude' => 18.3566,
        'longitude' => 121.6406,
    ]);

    $this->location->weatherRecords()->createMany([
        [
            'date' => '2025-01-01',
            'temperature_max' => 36,
            'temperature_min' => 24,
            'precipitation' => 0,
            'wind_gusts_max' => 20,
        ],
        [
            'date' => '2025-01-02',
            'temperature_max' => 30,
            'temperature_min' => 23,
            'precipitation' => 70,
            'wind_gusts_max' => 65,
        ],
        [
            'date' => '2025-01-03',
            'temperature_max' => 33,
            'temperature_min' => 22,
            'precipitation' => 10,
            'wind_gusts_max' => 45,
        ],
    ]);

    $categories = [
        'heat',
        'rainfall',
        'strong_wind',
        'general',
    ];

    foreach ($categories as $category) {
        for ($i = 1; $i <= 20; $i++) {
            $question = Question::create([
                'code' => strtoupper($category).'-'.$i,
                'category' => $category,
                'difficulty' => 'medium',
                'scenario' => "Test scenario {$category} {$i}",
                'explanation' => 'Test explanation.',
                'source_url' => 'https://example.com',
                'is_active' => true,
                'is_dynamic' => true,
                'weather_variable' => 'temperature_max',
            ]);

            $question->choices()->createMany([
                [
                    'choice_text' => 'Correct answer',
                    'is_correct' => true,
                ],
                [
                    'choice_text' => 'Incorrect answer 1',
                    'is_correct' => false,
                ],
                [
                    'choice_text' => 'Incorrect answer 2',
                    'is_correct' => false,
                ],
                [
                    'choice_text' => 'Incorrect answer 3',
                    'is_correct' => false,
                ],
            ]);
        }
    }

    $this->generator = app(
        QuizGeneratorService::class
    );
});

test('quiz generates exactly ten questions', function () {
    $quiz = $this->generator->generate(
        $this->location
    );

    expect($quiz)->toHaveCount(10);
});

test('quiz contains no duplicate questions', function () {
    $quiz = $this->generator->generate(
        $this->location
    );

    expect($quiz->pluck('id')->unique())
        ->toHaveCount(10);
});

test('every generated question has four choices', function () {
    $quiz = $this->generator->generate(
        $this->location
    );

    foreach ($quiz as $question) {
        expect($question['choices'])->toHaveCount(4);
    }
});

test('replay prioritizes previously unseen questions', function () {
    $first = $this->generator->generate(
        $this->location
    );

    $second = $this->generator->generate(
        $this->location,
        $first->pluck('id')->all()
    );

    $repeated = $first->pluck('id')
        ->intersect($second->pluck('id'));

    expect($repeated)->toHaveCount(0);
});

test('quiz hides correct answers and explanations', function () {
    $quiz = $this->generator->generate(
        $this->location
    );

    foreach ($quiz as $question) {
        expect($question)
            ->not->toHaveKey('explanation');

        foreach ($question['choices'] as $choice) {
            expect($choice)
                ->not->toHaveKey('is_correct');
        }
    }
});

test('quiz excludes inactive questions', function () {
    $inactive = Question::firstOrFail();

    $inactive->update([
        'is_active' => false,
    ]);

    $quiz = $this->generator->generate(
        $this->location
    );

    expect($quiz->pluck('id')->all())
        ->not->toContain($inactive->id);
});

test('quiz handles exhausted question history', function () {
    $history = Question::pluck('id')->all();

    $quiz = $this->generator->generate(
        $this->location,
        $history
    );

    expect($quiz)->toHaveCount(10);

    expect($quiz->pluck('id')->unique())
        ->toHaveCount(10);
});

test('quiz rejects insufficient eligible questions', function () {
    Question::query()->update([
        'is_active' => false,
    ]);

    expect(fn () => $this->generator->generate(
        $this->location
    ))->toThrow(RuntimeException::class);
});

test('quiz maintains category coverage', function () {
    $quiz = $this->generator->generate(
        $this->location
    );

    expect($quiz->pluck('category')->all())
        ->toContain('heat')
        ->toContain('rainfall')
        ->toContain('strong_wind')
        ->toContain('general');
});

test('quiz handles shortages in a weather category', function () {
    Question::where('category', 'heat')->update([
        'is_active' => false,
    ]);

    $quiz = $this->generator->generate(
        $this->location
    );

    expect($quiz)->toHaveCount(10);

    expect($quiz->pluck('id')->unique())
        ->toHaveCount(10);
});

test('static questions are excluded even when drafts are enabled', function () {
    $static = Question::firstOrFail();
    $static->update(['is_dynamic' => false]);

    $quiz = $this->generator->generate($this->location, [], true);

    expect($quiz)->toHaveCount(10)
        ->and($quiz->pluck('id')->all())->not->toContain($static->id);
});

test('missing historical data never falls back to static practice', function () {
    $this->location->weatherRecords()->delete();
    Question::query()->update(['is_dynamic' => false]);

    expect(fn () => $this->generator->generate($this->location, [], true))
        ->toThrow(InsufficientQuizQuestions::class);
});
