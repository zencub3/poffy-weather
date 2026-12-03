<?php

namespace App\Services;

use App\Exceptions\NoHistoricalWeather;
use App\Models\Location;

class QuestionAllocationService
{
    public function __construct(
        protected WeatherAnalysisService $weatherAnalysis
    ) {}

    public function allocate(Location $location): array
    {
        try {
            $analysis = $this->weatherAnalysis->analyze($location);
        } catch (NoHistoricalWeather) {
            return $this->allocateFromFrequencies([]);
        }

        return $this->allocateFromFrequencies(
            $analysis['category_frequency']
        );
    }

    public function allocateFromFrequencies(
        array $frequencies
    ): array {
        $allocation = [
            'heat' => 1,
            'rainfall' => 1,
            'strong_wind' => 1,
            'general' => 2,
        ];

        $remaining = 5;

        $weights = [
            'heat' => max(0, $frequencies['heat'] ?? 0),
            'rainfall' => max(0, $frequencies['rainfall'] ?? 0),
            'strong_wind' => max(0, $frequencies['strong_wind'] ?? 0),
        ];

        $totalWeight = array_sum($weights);

        if ($totalWeight <= 0) {
            $weights = [
                'heat' => 1,
                'rainfall' => 1,
                'strong_wind' => 1,
            ];

            $totalWeight = 3;
        }

        $remainders = [];
        $distributed = 0;

        foreach ($weights as $category => $weight) {
            $quota = ($weight / $totalWeight)
                * $remaining;

            $whole = (int) floor($quota);

            $allocation[$category] += $whole;

            $remainders[$category] = $quota - $whole;

            $distributed += $whole;
        }

        arsort($remainders);

        $leftover = $remaining - $distributed;

        foreach ($remainders as $category => $remainder) {
            if ($leftover <= 0) {
                break;
            }

            $allocation[$category]++;
            $leftover--;
        }

        return $allocation;
    }
}
