<?php

use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

test('project setup is repeatable and preserves the app key and existing users', function () {
    $key = config('app.key');
    $user = User::factory()->create();

    $this->artisan('app:setup')->assertSuccessful();
    $this->artisan('app:setup')->assertSuccessful();

    expect(config('app.key'))->toBe($key);
    expect(Location::count())->toBe(29);
    expect(Location::distinct()->count('psgc_code'))->toBe(29);
    expect(Location::whereNull('latitude')->orWhereNull('longitude')->count())->toBe(0);
    expect(Location::where('province', '!=', 'Cagayan')->count())->toBe(0);
    $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => $user->email]);
});

test('project setup generates a missing key without overwriting other environment settings', function () {
    $directory = sys_get_temp_dir().'/poffy-weather-env-'.bin2hex(random_bytes(8));
    File::makeDirectory($directory);
    File::put($directory.'/.env', "APP_KEY=\nAPP_NAME=LocalTest\n");

    $originalDirectory = $this->app->environmentPath();
    $this->app->useEnvironmentPath($directory);
    config(['app.key' => null]);

    try {
        $this->artisan('app:setup')->assertSuccessful();
        $environment = File::get($directory.'/.env');

        expect($environment)->toMatch('/APP_KEY=base64:[A-Za-z0-9+\/=]+/');
        expect($environment)->toContain('APP_NAME=LocalTest');

        $this->artisan('app:setup')->assertSuccessful();
        expect(File::get($directory.'/.env'))->toBe($environment);
    } finally {
        $this->app->useEnvironmentPath($originalDirectory);
        File::deleteDirectory($directory);
    }
});

test('project setup refuses to run against a production environment', function () {
    $this->app->detectEnvironment(fn () => 'production');

    $this->artisan('app:setup')->assertFailed();
    expect(Location::count())->toBe(0);
});
