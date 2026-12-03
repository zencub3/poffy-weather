<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

class LocationSeeder extends Seeder
{
    public function run($this->call(LocationSeeder::class);): void
    {
        $path = database_path(
            'data/cagayan_locations.json'
        );

        if (!File::exists($path)) {
            throw new RuntimeException(
                'Cagayan location data file is missing.'
            );
        }

        $locations = json_decode(
            File::get($path),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        if (!is_array($locations) || count($locations) !== 29) {
            throw new RuntimeException(
                'Expected exactly 29 Cagayan locations.'
            );
        }

        $codes = [];

        foreach ($locations as $location) {
            if (
                !isset(
                    $location['psgc_code'],
                    $location['name'],
                    $location['latitude'],
                    $location['longitude']
                )
                || !preg_match(
                    '/^02015\d{5}$/',
                    (string) $location['psgc_code']
                )
                || ($location['province'] ?? '') !== 'Cagayan'
                || !is_numeric($location['latitude'])
                || !is_numeric($location['longitude'])
                || abs($location['latitude']) > 90
                || abs($location['longitude']) > 180
                || in_array($location['psgc_code'], $codes, true)
            ) {
                throw new RuntimeException(
                    'Invalid or duplicate location record.'
                );
            }

            $codes[] = $location['psgc_code'];
        }

        DB::transaction(function () use ($locations) {
            foreach ($locations as $location) {
                Location::updateOrCreate(
                    [
                        'psgc_code' => $location['psgc_code'],
                    ],
                    [
                        'name' => $location['name'],
                        'province' => $location['province'],
                        'latitude' => $location['latitude'],
                        'longitude' => $location['longitude'],
                    ]
                );
            }
        });

        $this->command?->info(
            '29 Cagayan locations successfully seeded.'
        );
    }
}
