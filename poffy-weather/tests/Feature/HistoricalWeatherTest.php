<?php

use App\Models\Location;
use App\Models\WeatherRecord;
use App\Services\OpenMeteoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'services.open_meteo.historical_url' =>
            'https://archive-api.open-meteo.com/v1/archive',
    ]);

    Http::preventStrayRequests();

    $this->location = Location::create([
        'psgc_code' => '0201504000',
        'name' => 'Aparri',
        'province' => 'Cagayan',
        'latitude' => 18.3566,
        'longitude' => 121.6406,
    ]);

    $this->weatherData = [
        'daily' => [
            'time' => [
                '2025-01-01',
                '2025-01-02',
            ],
            'temperature_2m_max' => [26.4, 25.1],
            'temperature_2m_min' => [23.8, 23.6],
            'precipitation_sum' => [2.2, 68.1],
            'wind_speed_10m_max' => [26.3, 19.7],
            'wind_gusts_10m_max' => [50.8, 38.9],
            'weather_code' => [51, 65],
        ],
    ];
});

test('historical weather can be retrieved', function () {
    Http::fake([
        'https://archive-api.open-meteo.com/*' =>
            Http::response($this->weatherData, 200),
    ]);

    $result = app(OpenMeteoService::class)
        ->fetchHistoricalWeather(
            $this->location,
            '2025-01-01',
            '2025-01-02'
        );

    expect($result['time'])->toHaveCount(2);
    expect($result['temperature_2m_max'][0])->toBe(26.4);
});

test('historical weather can be stored', function () {
    Http::fake([
        'https://archive-api.open-meteo.com/*' =>
            Http::response($this->weatherData, 200),
    ]);

    $count = app(OpenMeteoService::class)
        ->syncHistoricalWeather(
            $this->location,
            '2025-01-01',
            '2025-01-02'
        );

    expect($count)->toBe(2);

    $this->assertDatabaseCount('weather_records', 2);

    $this->assertDatabaseHas('weather_records', [
        'location_id' => $this->location->id,
        'date' => '2025-01-01',
        'temperature_max' => 26.4,
        'precipitation' => 2.2,
    ]);
});

test('weather synchronization prevents duplicate records', function () {
    Http::fake([
        'https://archive-api.open-meteo.com/*' =>
            Http::response($this->weatherData, 200),
    ]);

    $service = app(OpenMeteoService::class);

    $service->syncHistoricalWeather(
        $this->location,
        '2025-01-01',
        '2025-01-02'
    );

    $service->syncHistoricalWeather(
        $this->location,
        '2025-01-01',
        '2025-01-02'
    );

    expect(WeatherRecord::count())->toBe(2);
});

test('missing weather values are preserved', function () {
    $data = $this->weatherData;

    $data['daily']['precipitation_sum'][0] = null;

    Http::fake([
        'https://archive-api.open-meteo.com/*' =>
            Http::response($data, 200),
    ]);

    app(OpenMeteoService::class)
        ->syncHistoricalWeather(
            $this->location,
            '2025-01-01',
            '2025-01-02'
        );

    $record = WeatherRecord::where(
        'date',
        '2025-01-01'
    )->firstOrFail();

    expect($record->precipitation)->toBeNull();
});

test('historical weather rejects missing coordinates', function () {
    $this->location->update([
        'latitude' => null,
    ]);

    expect(fn () => app(OpenMeteoService::class)
        ->fetchHistoricalWeather(
            $this->location,
            '2025-01-01',
            '2025-01-02'
        ))
        ->toThrow(InvalidArgumentException::class);

    Http::assertNothingSent();
});

test('incomplete historical responses are rejected', function () {
    $data = $this->weatherData;

    $data['daily']['temperature_2m_max'] = [26.4];

    Http::fake([
        'https://archive-api.open-meteo.com/*' =>
            Http::response($data, 200),
    ]);

    expect(fn () => app(OpenMeteoService::class)
        ->syncHistoricalWeather(
            $this->location,
            '2025-01-01',
            '2025-01-02'
        ))
        ->toThrow(UnexpectedValueException::class);

    $this->assertDatabaseCount('weather_records', 0);
});

test('historical weather handles API failures', function () {
    Http::fake([
        'https://archive-api.open-meteo.com/*' =>
            Http::response([
                'error' => true,
                'reason' => 'Service unavailable',
            ], 503),
    ]);

    expect(fn () => app(OpenMeteoService::class)
        ->syncHistoricalWeather(
            $this->location,
            '2025-01-01',
            '2025-01-02'
        ))
        ->toThrow(
            \Illuminate\Http\Client\RequestException::class
        );

    $this->assertDatabaseCount('weather_records', 0);
});
