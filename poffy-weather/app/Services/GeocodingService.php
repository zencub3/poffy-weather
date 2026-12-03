<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GeocodingService
{
    public function search(string $name): Collection
    {
        $searchName = $this->normalize($name);

        $response = Http::timeout(
            config('services.open_meteo.timeout')
        )
            ->retry(3, 500)
            ->get(
                config('services.open_meteo.geocoding_url'),
                [
                    'name' => $searchName,
                    'count' => 100,
                    'language' => 'en',
                    'countryCode' => 'PH',
                ]
            )
            ->throw();

        return collect($response->json('results', []))
            ->filter(function ($result) use ($searchName) {
                return
                    ($result['country_code'] ?? '') === 'PH'

                    && $this->normalize(
                        $result['admin1'] ?? ''
                    ) === 'cagayan valley'

                    && $this->normalize(
                        $result['admin2'] ?? ''
                    ) === 'cagayan'

                    && $this->normalize(
                        $result['name'] ?? ''
                    ) === $searchName

                    && in_array(
                        $result['feature_code'] ?? '',
                        ['PPLA', 'PPLA2', 'PPLA3', 'PPLA4', 'PPL'],
                        true
                    )

                    && is_numeric($result['latitude'] ?? null)
                    && is_numeric($result['longitude'] ?? null)

                    && abs($result['latitude']) <= 90
                    && abs($result['longitude']) <= 180;
            })
            ->values();
    }

    private function normalize(string $value): string
    {
        $value = Str::lower(Str::ascii(trim($value)));

        $value = preg_replace(
            '/^(province of|municipality of|city of)\s+/i',
            '',
            $value
        );

        $value = preg_replace(
            '/\s+city$/i',
            '',
            $value
        );

        return trim($value);
    }
}
