<?php

use App\Models\Location;
use App\Services\WeatherAnalysisService;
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
        [
            'date' => '2025-01-04',
            'temperature_max' => null,
            'temperature_min' => null,
            'precipitation' => null,
            'wind_gusts_max' => null,
        ],
    ]);
});

test('weather analysis calculates historical statistics', function () {
    $result = app(WeatherAnalysisService::class)
        ->analyze($this->location);

    expect($result['total_days'])->toBe(4);

    expect($result['temperature']['hot_days'])
        ->toBe(2);

    expect($result['temperature']['extreme_heat_days'])
        ->toBe(1);

    expect($result['rainfall']['heavy_rain_days'])
        ->toBe(1);

    expect($result['wind']['strong_wind_days'])
        ->toBe(2);

    expect($result['wind']['very_strong_wind_days'])
        ->toBe(1);
});

test('weather frequencies exclude missing values', function () {
    $result = app(WeatherAnalysisService::class)
        ->analyze($this->location);

    expect($result['category_frequency']['heat'])
        ->toBe(66.67);

    expect($result['category_frequency']['rainfall'])
        ->toBe(33.33);

    expect($result['category_frequency']['strong_wind'])
        ->toBe(66.67);
});

test('weather analysis rejects an empty dataset', function () {
    $this->location->weatherRecords()->delete();

    expect(fn () => app(WeatherAnalysisService::class)
        ->analyze($this->location))
        ->toThrow(RuntimeException::class);
});

test('unavailable weather variables return null frequency', function () {
    $this->location->weatherRecords()->update([
        'precipitation' => null,
    ]);

    $result = app(WeatherAnalysisService::class)
        ->analyze($this->location);

    expect($result['valid_days']['rainfall'])
        ->toBe(0);

    expect($result['category_frequency']['rainfall'])
        ->toBeNull();
});
