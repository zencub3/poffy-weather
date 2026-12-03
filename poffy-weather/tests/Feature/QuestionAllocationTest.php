<?php

use App\Services\QuestionAllocationService;

beforeEach(function () {
    $this->service = app(
        QuestionAllocationService::class
    );
});

test('question allocation always totals ten', function () {
    $result = $this->service->allocateFromFrequencies([
        'heat' => 65,
        'rainfall' => 25,
        'strong_wind' => 10,
    ]);

    expect(array_sum($result))->toBe(10);
});

test('frequent weather conditions receive more questions', function () {
    $result = $this->service->allocateFromFrequencies([
        'heat' => 90,
        'rainfall' => 5,
        'strong_wind' => 5,
    ]);

    expect($result['heat'])
        ->toBeGreaterThan($result['rainfall']);

    expect($result['heat'])
        ->toBeGreaterThan($result['strong_wind']);
});

test('all categories receive guaranteed questions', function () {
    $result = $this->service->allocateFromFrequencies([
        'heat' => 100,
        'rainfall' => 0,
        'strong_wind' => 0,
    ]);

    expect($result['heat'])
        ->toBeGreaterThanOrEqual(1);

    expect($result['rainfall'])
        ->toBeGreaterThanOrEqual(1);

    expect($result['strong_wind'])
        ->toBeGreaterThanOrEqual(1);

    expect($result['general'])->toBe(2);
});

test('allocation handles zero weather frequencies', function () {
    $result = $this->service->allocateFromFrequencies([
        'heat' => 0,
        'rainfall' => 0,
        'strong_wind' => 0,
    ]);

    expect(array_sum($result))->toBe(10);
});

test('allocation handles missing weather frequencies', function () {
    $result = $this->service->allocateFromFrequencies([
        'heat' => null,
        'rainfall' => null,
        'strong_wind' => null,
    ]);

    expect(array_sum($result))->toBe(10);
});

test('allocation handles different weather profiles', function () {
    $hot = $this->service->allocateFromFrequencies([
        'heat' => 90,
        'rainfall' => 5,
        'strong_wind' => 5,
    ]);

    $rainy = $this->service->allocateFromFrequencies([
        'heat' => 5,
        'rainfall' => 90,
        'strong_wind' => 5,
    ]);

    expect($hot['heat'])
        ->toBeGreaterThan($rainy['heat']);

    expect($rainy['rainfall'])
        ->toBeGreaterThan($hot['rainfall']);
});
