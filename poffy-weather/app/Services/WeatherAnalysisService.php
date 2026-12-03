<?php

namespace App\Services;

use App\Exceptions\NoHistoricalWeather;
use App\Models\Location;

class WeatherAnalysisService
{
    public const START_DATE = '2021-01-01';

    public const END_DATE = '2025-12-31';

    public function analyze(Location $location): array
    {
        $query = $location->weatherRecords()
            ->whereBetween('date', [
                self::START_DATE,
                self::END_DATE,
            ]);

        $totalDays = (clone $query)->count();

        if ($totalDays === 0) {
            throw new NoHistoricalWeather(
                'No historical weather data available.'
            );
        }

        $validTemperatureDays = (clone $query)
            ->whereNotNull('temperature_max')
            ->count();

        $validRainfallDays = (clone $query)
            ->whereNotNull('precipitation')
            ->count();

        $validWindDays = (clone $query)
            ->whereNotNull('wind_gusts_max')
            ->count();

        $extremeHeatDays = (clone $query)
            ->where('temperature_max', '>=', 35)
            ->count();

        $hotDays = (clone $query)
            ->where('temperature_max', '>=', 32)
            ->count();

        $heavyRainDays = (clone $query)
            ->where('precipitation', '>=', 50)
            ->count();

        $veryHeavyRainDays = (clone $query)
            ->where('precipitation', '>=', 100)
            ->count();

        $strongWindDays = (clone $query)
            ->where('wind_gusts_max', '>=', 40)
            ->count();

        $veryStrongWindDays = (clone $query)
            ->where('wind_gusts_max', '>=', 60)
            ->count();

        return [
            'location' => $location->name,
            'psgc_code' => $location->psgc_code,

            'period' => [
                'start' => self::START_DATE,
                'end' => self::END_DATE,
            ],

            'total_days' => $totalDays,

            'valid_days' => [
                'temperature' => $validTemperatureDays,
                'rainfall' => $validRainfallDays,
                'wind' => $validWindDays,
            ],

            'temperature' => [
                'highest' => (clone $query)
                    ->max('temperature_max'),

                'lowest' => (clone $query)
                    ->min('temperature_min'),

                'average_daily_max' => (clone $query)
                    ->avg('temperature_max'),

                'hot_days' => $hotDays,

                'extreme_heat_days' => $extremeHeatDays,
            ],

            'rainfall' => [
                'highest_daily' => (clone $query)
                    ->max('precipitation'),

                'average_daily' => (clone $query)
                    ->avg('precipitation'),

                'heavy_rain_days' => $heavyRainDays,

                'very_heavy_rain_days' => $veryHeavyRainDays,
            ],

            'wind' => [
                'highest_speed' => (clone $query)
                    ->max('wind_speed_max'),

                'highest_gust' => (clone $query)
                    ->max('wind_gusts_max'),

                'strong_wind_days' => $strongWindDays,

                'very_strong_wind_days' => $veryStrongWindDays,
            ],

            'category_frequency' => [
                'heat' => $this->percentage(
                    $hotDays,
                    $validTemperatureDays
                ),

                'rainfall' => $this->percentage(
                    $heavyRainDays,
                    $validRainfallDays
                ),

                'strong_wind' => $this->percentage(
                    $strongWindDays,
                    $validWindDays
                ),
            ],
        ];
    }

    private function percentage(
        int $count,
        int $total
    ): ?float {
        if ($total === 0) {
            return null;
        }

        return round(($count / $total) * 100, 2);
    }
}
