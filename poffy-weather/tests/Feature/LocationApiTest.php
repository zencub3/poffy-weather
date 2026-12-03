<?php

use App\Models\Location;
use App\Services\PsgcService;
use App\Services\LocationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'cache.default' => 'array',
        'services.psgc.base_url' => 'https://psgc.cloud/api',
        'services.psgc.province_code' => '0201500000',
        'services.psgc.timeout' => 15,
    ]);

    Cache::flush();

    Http::preventStrayRequests();

    Http::fake([
        'https://psgc.cloud/api/municipalities' =>
            Http::response([
                [
                    'code' => '0201504000',
                    'name' => 'Aparri',
                ],
                [
                    'code' => '0201507000',
                    'name' => 'Baggao',
                ],
                [
                    'code' => '0203101000',
                    'name' => 'Outside Cagayan',
                ],
            ], 200),

        'https://psgc.cloud/api/cities' =>
            Http::response([
                [
                    'code' => '0201529000',
                    'name' => 'Tuguegarao City',
                ],
            ], 200),
    ]);
});

test('PSGC retrieves only Cagayan locations', function () {
    $locations = app(PsgcService::class)
        ->getCagayanLocations();

    expect($locations)->toHaveCount(3);

    expect($locations->pluck('name')->all())
        ->toContain('Aparri')
        ->toContain('Baggao')
        ->toContain('Tuguegarao City')
        ->not->toContain('Outside Cagayan');
});

test('PSGC caches retrieved locations', function () {
    $service = app(PsgcService::class);

    $service->getCagayanLocations();
    $service->getCagayanLocations();

    Http::assertSentCount(2);
});

test('locations can be saved to the database', function () {
    $count = app(LocationService::class)
        ->syncLocations();

    expect($count)->toBe(3);

    $this->assertDatabaseCount('locations', 3);

    $this->assertDatabaseHas('locations', [
        'name' => 'Aparri',
        'province' => 'Cagayan',
    ]);
});

test('location synchronization prevents duplicates', function () {
    $service = app(LocationService::class);

    $service->syncLocations();
    $service->syncLocations();

    expect(Location::count())->toBe(3);
});

test('location synchronization preserves coordinates', function () {
    $service = app(LocationService::class);

    $service->syncLocations();

    $location = Location::where('name', 'Aparri')
        ->firstOrFail();

    $location->update([
        'latitude' => 18.3566,
        'longitude' => 121.6406,
    ]);

    $service->syncLocations();

    expect($location->fresh()->latitude)->toBe(18.3566);
    expect($location->fresh()->longitude)->toBe(121.6406);
});
