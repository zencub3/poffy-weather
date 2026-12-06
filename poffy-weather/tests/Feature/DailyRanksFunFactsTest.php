<?php

use App\Models\Location;
use App\Services\QuizAttemptService;
use App\Services\QuizScoringService;
use App\Services\WeatherFunFactService;
use Carbon\Carbon;
use Database\Seeders\QuestionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

test('Philippine midnight expires unfinished rounds without deleting their saved answers', function () {
    $this->travelTo(Carbon::parse('2026-12-05 15:59:00', 'UTC'));
    fakePoffyCurrentWeather();
    $this->seed(QuestionSeeder::class);
    $location = Location::create(['psgc_code' => '0201504000', 'name' => 'Aparri', 'province' => 'Cagayan', 'latitude' => 18.3566, 'longitude' => 121.6406]);
    $location->weatherRecords()->create(['date' => '2025-01-01', 'temperature_max' => 36, 'temperature_min' => 24, 'precipitation' => 60, 'wind_speed_max' => 30, 'wind_gusts_max' => 45]);
    $player = (string) Str::uuid();
    $attempt = app(QuizAttemptService::class)->start($location, $player);
    expect($attempt->isExpired())->toBeFalse();
    $this->travel(1)->minutes();
    expect($attempt->isExpired())->toBeTrue()
        ->and(app(QuizAttemptService::class)->currentAttempt($player))->toBeNull();
    expect(fn () => app(QuizScoringService::class)->answer($attempt, $attempt->questions[0]->id, 0))->toThrow(ValidationException::class);
    $this->artisan('quiz:expire')->assertSuccessful();
    expect($attempt->fresh()->status)->toBe('abandoned')->and($attempt->questions)->toHaveCount(10);
});

test('fun facts use the selected location archive window and earliest tied date', function () {
    $location = Location::create(['psgc_code' => '0201504000', 'name' => 'Aparri', 'province' => 'Cagayan']);
    $location->weatherRecords()->createMany([
        ['date' => '2025-01-02', 'temperature_max' => 36, 'precipitation' => null],
        ['date' => '2025-01-01', 'temperature_max' => 36, 'precipitation' => 20],
        ['date' => '2026-01-01', 'temperature_max' => 99, 'precipitation' => 999],
    ]);
    $facts = app(WeatherFunFactService::class)->forLocation($location);
    expect($facts)->toHaveCount(2)
        ->and($facts[0]['value'])->toBe('36.0')
        ->and($facts[0]['date'])->toBe('January 1, 2025')
        ->and($facts[1]['value'])->toBe('20.0')
        ->and($facts[0]['source'])->toBe('https://open-meteo.com/en/docs/historical-weather-api');
});

test('all five ranks have supplied cat assets and Aaron Clerf requires a perfect score', function () {
    $ranks = config('ranks');
    expect($ranks)->toHaveCount(5);
    foreach ($ranks as $rank) {
        expect(file_exists(public_path('images/ranks/'.$rank['image'])))->toBeTrue();
        expect(app(QuizScoringService::class)->rank($rank['minimum']))->toBe($rank['name']);
    }
    expect(app(QuizScoringService::class)->rank(99))->not->toBe('Aaron Clerf');
});
