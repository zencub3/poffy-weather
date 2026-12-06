<?php

use App\Models\Location;
use App\Models\Question;
use App\Services\DynamicQuestionService;
use Database\Seeders\QuestionSeeder;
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
            'precipitation' => 10,
        ],
        [
            'date' => '2025-01-02',
            'precipitation' => 68.1,
        ],
    ]);

    $this->question = Question::create([
        'code' => 'TEST-DYN-001',
        'category' => 'rainfall',
        'difficulty' => 'medium',
        'scenario' => 'On {date}, {location} experienced {precipitation} mm of precipitation.',
        'explanation' => 'Consider official weather advisories.',
        'is_dynamic' => true,
        'weather_variable' => 'precipitation',
        'minimum_value' => 50,
        'is_active' => false,
    ]);

    $this->service = app(
        DynamicQuestionService::class
    );
});

test('dynamic questions use actual historical values', function () {
    $result = $this->service->render(
        $this->question,
        $this->location
    );

    expect($result['scenario'])
        ->toContain('Aparri')
        ->toContain('January 2, 2025')
        ->toContain('68.1 mm');
});

test('dynamic questions respect minimum weather values', function () {
    $result = $this->service->render(
        $this->question,
        $this->location
    );

    expect($result['weather_date'])
        ->toBe('2025-01-02');
});

test('dynamic questions reject missing eligible records', function () {
    $this->question->update([
        'minimum_value' => 500,
    ]);

    expect(fn () => $this->service->render(
        $this->question,
        $this->location
    ))->toThrow(RuntimeException::class);
});

test('unsupported weather variables are rejected', function () {
    $this->question->update([
        'weather_variable' => 'invalid_field',
    ]);

    expect(fn () => $this->service->render(
        $this->question,
        $this->location
    ))->toThrow(InvalidArgumentException::class);
});

test('static questions remain unchanged', function () {
    $this->question->update([
        'is_dynamic' => false,
        'scenario' => 'Static test question.',
    ]);

    $result = $this->service->render(
        $this->question,
        $this->location
    );

    expect($result['scenario'])
        ->toBe('Static test question.');
});

test('unresolved placeholders are rejected', function () {
    $this->question->update([
        'scenario' => 'Weather value: {unknown_field}',
    ]);

    expect(fn () => $this->service->render(
        $this->question,
        $this->location
    ))->toThrow(RuntimeException::class);
});

test('numerical historical choices are calculated from the same dated record', function () {
    $this->seed(QuestionSeeder::class);
    $this->location->weatherRecords()->create([
        'date' => '2025-01-03', 'temperature_max' => 36, 'temperature_min' => 24,
    ]);
    $question = Question::where('code', 'HIST-HEAT-003')->firstOrFail();
    $rendered = $this->service->render($question, $this->location);
    $correct = $question->choices->firstWhere('is_correct', true);

    expect($rendered['weather_date'])->toBe('2025-01-03')
        ->and($rendered['scenario'])->toContain('36.0°C', '24.0°C', 'Aparri')
        ->and($rendered['choices'][$correct->id])->toBe('12.0°C')
        ->and(array_unique($rendered['choices']))->toHaveCount(4)
        ->and(implode(' ', $rendered['choices']))->not->toContain('{');
});
