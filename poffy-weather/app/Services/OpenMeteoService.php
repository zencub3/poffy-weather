<?php

namespace App\Services;

use App\Models\Location;
use App\Models\WeatherRecord;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use UnexpectedValueException;

class OpenMeteoService
{
    private const VARIABLES = [
        'temperature_2m_max' => 'temperature_max',
        'temperature_2m_min' => 'temperature_min',
        'precipitation_sum' => 'precipitation',
        'wind_speed_10m_max' => 'wind_speed_max',
        'wind_gusts_10m_max' => 'wind_gusts_max',
        'weather_code' => 'weather_code',
    ];

    public function fetchHistoricalWeather(
        Location $location,
        string $startDate,
        string $endDate
    ): array {
        if (
            $location->latitude === null ||
            $location->longitude === null ||
            abs($location->latitude) > 90 ||
            abs($location->longitude) > 180
        ) {
            throw new InvalidArgumentException(
                'Location has invalid or missing coordinates.'
            );
        }

        $start = CarbonImmutable::parse($startDate);
        $end = CarbonImmutable::parse($endDate);

        if ($start->greaterThan($end)) {
            throw new InvalidArgumentException(
                'Invalid historical date range.'
            );
        }

        $response = Http::timeout(60)
            ->retry(3, 1000)
            ->get(
                config('services.open_meteo.historical_url'),
                [
                    'latitude' => $location->latitude,
                    'longitude' => $location->longitude,
                    'start_date' => $start->toDateString(),
                    'end_date' => $end->toDateString(),
                    'daily' => implode(
                        ',',
                        array_keys(self::VARIABLES)
                    ),
                    'temperature_unit' => 'celsius',
                    'wind_speed_unit' => 'kmh',
                    'precipitation_unit' => 'mm',
                    'timezone' => 'Asia/Manila',
                ]
            )
            ->throw();

        $daily = $response->json('daily');

        if (
            !is_array($daily) ||
            !isset($daily['time']) ||
            !is_array($daily['time'])
        ) {
            throw new UnexpectedValueException(
                'Invalid historical weather response.'
            );
        }

        $expectedDates = [];

        for ($date = $start; $date <= $end; $date = $date->addDay()) {
            $expectedDates[] = $date->toDateString();
        }

        if ($daily['time'] !== $expectedDates) {
            throw new UnexpectedValueException(
                'Historical weather dates are incomplete.'
            );
        }

        foreach (self::VARIABLES as $apiField => $dbField) {
            if (
                !isset($daily[$apiField]) ||
                !is_array($daily[$apiField]) ||
                count($daily[$apiField]) !== count($expectedDates)
            ) {
                throw new UnexpectedValueException(
                    "Invalid weather field: {$apiField}"
                );
            }
        }

        return $daily;
    }

    public function syncHistoricalWeather(
        Location $location,
        string $startDate,
        string $endDate
    ): int {
        $daily = $this->fetchHistoricalWeather(
            $location,
            $startDate,
            $endDate
        );

        $records = [];
        $timestamp = now();

        foreach ($daily['time'] as $index => $date) {
            $record = [
                'location_id' => $location->id,
                'date' => $date,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ];

            foreach (self::VARIABLES as $apiField => $dbField) {
                $value = $daily[$apiField][$index];

                if ($value !== null && !is_numeric($value)) {
                    throw new UnexpectedValueException(
                        "Invalid value in {$apiField}"
                    );
                }

                $record[$dbField] = $value;
            }

            $records[] = $record;
        }

        DB::transaction(function () use ($records) {
            foreach (array_chunk($records, 80) as $chunk) {
                WeatherRecord::upsert(
                    $chunk,
                    ['location_id', 'date'],
                    [
                        'temperature_max',
                        'temperature_min',
                        'precipitation',
                        'wind_speed_max',
                        'wind_gusts_max',
                        'weather_code',
                        'updated_at',
                    ]
                );
            }
        });

        return count($records);
    }
}
