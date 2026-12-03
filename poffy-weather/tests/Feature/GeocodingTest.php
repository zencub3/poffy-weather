<?php

use App\Services\GeocodingService;
use Illuminate\Support\Facades\Http;

test('geocoding rejects incorrect geographic locations', function () {
    Http::preventStrayRequests();

    Http::fake([
        'https://geocoding-api.open-meteo.com/*' =>
            Http::response([
                'results' => [
                    [
                        'name' => 'Aparri',
                        'country_code' => 'PH',
                        'admin1' => 'Cagayan Valley',
                        'admin2' => 'Province of Cagayan',
                        'feature_code' => 'PPLA3',
                        'latitude' => 18.3566,
                        'longitude' => 121.6406,
                    ],
                    [
                        'name' => 'Aparri',
                        'country_code' => 'PH',
                        'admin1' => 'Cordillera',
                        'admin2' => 'Province of Ifugao',
                        'feature_code' => 'PPL',
                        'latitude' => 16.92615,
                        'longitude' => 121.56584,
                    ],
                    [
                        'name' => 'Aparri Airfield',
                        'country_code' => 'PH',
                        'admin1' => 'Cagayan Valley',
                        'admin2' => 'Province of Cagayan',
                        'feature_code' => 'AIRF',
                        'latitude' => 18.35532,
                        'longitude' => 121.65185,
                    ],
                ],
            ], 200),
    ]);

    $results = app(GeocodingService::class)
        ->search('Aparri');

    expect($results)->toHaveCount(1);

    expect($results->first()['latitude'])
        ->toBe(18.3566);

    expect($results->first()['longitude'])
        ->toBe(121.6406);
});

test('geocoding handles an empty result', function () {
    Http::preventStrayRequests();

    Http::fake([
        'https://geocoding-api.open-meteo.com/*' =>
            Http::response(['results' => []], 200),
    ]);

    $results = app(GeocodingService::class)
        ->search('Unknown Location');

    expect($results)->toBeEmpty();
});
