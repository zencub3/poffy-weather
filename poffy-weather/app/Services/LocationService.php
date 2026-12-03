<?php

namespace App\Services;
use App\Models\Location;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LocationService
{
    public function __construct(
        protected PsgcService $psgcService
    ) {}

    public function syncLocations(): int
    {
        $locations = $this->psgcService->getCagayanLocations();

        return DB::transaction(function () use ($locations) {
            foreach ($locations as $location) {
                Location::updateOrCreate(
                    [
                        'psgc_code' => $location['code'],
                    ],
                    [
                        'name' => $location['name'],
                        'province' => 'Cagayan',
                    ]
                );
            }

            return $locations->count();
        });
    }

    public function getLocations(): Collection
    {
        return Location::orderBy('name')->get();
    }

    public function findByPsgcCode(string $code): ?Location
    {
        return Location::where('psgc_code', $code)->first();
    }
}
