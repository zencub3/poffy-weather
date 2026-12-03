<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Collection;
use UnexpectedValueException;

class PsgcService
{
    public function getCagayanLocations(): Collection
    {
        $cachedLocations = Cache::remember(
            'psgc.cagayan.locations.v2',
            now()->addHours(24),
            function () {
                $baseUrl = rtrim(
                    config('services.psgc.base_url'),
                    '/'
                );

                $provincePrefix = substr(
                    (string) config('services.psgc.province_code'),
                    0,
                    5
                );

                $municipalities = Http::timeout(
                    config('services.psgc.timeout')
                )
                    ->retry(3, 500)
                    ->get($baseUrl . '/municipalities')
                    ->throw()
                    ->json();

                $cities = Http::timeout(
                    config('services.psgc.timeout')
                )
                    ->retry(3, 500)
                    ->get($baseUrl . '/cities')
                    ->throw()
                    ->json();

                if (!is_array($municipalities) || !is_array($cities)) {
                    throw new UnexpectedValueException(
                        'Invalid PSGC API response.'
                    );
                }

                $locations = collect($municipalities)
                    ->merge($cities)
                    ->filter(function ($location) use ($provincePrefix) {
                        return isset($location['code'], $location['name'])
                            && str_starts_with(
                                (string) $location['code'],
                                $provincePrefix
                            );
                    })
                    ->map(function ($location) {
                        return [
                            'code' => (string) $location['code'],
                            'name' => $location['name'],
                        ];
                    })
                    ->unique('code')
                    ->sortBy('name')
                    ->values();

                if ($locations->isEmpty()) {
                    throw new UnexpectedValueException(
                        'No Cagayan locations were returned.'
                    );
                }

                return $locations->toArray();
            }
        );

        return collect($cachedLocations);
    }
}
