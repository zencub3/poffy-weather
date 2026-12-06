<?php

namespace App\Services;

class ChoicePointsService
{
    public function assign(array $closeness): array
    {
        $bands = [];
        foreach ($closeness as $index => $quality) {
            [$min, $max] = match (true) {
                $quality === 100 => [85, 99],
                $quality >= 60 => [60, 79],
                $quality >= 30 => [35, 54],
                default => [11, 29],
            };
            $bands[$min]['max'] = $max;
            $bands[$min]['indices'][] = $index;
        }
        $result = [];
        foreach ($bands as $min => $band) {
            $points = collect(range($min, $band['max']))->shuffle()->take(count($band['indices']))->sort()->values()->all();
            $indices = $band['indices'];
            usort($indices, fn ($a, $b) => $closeness[$a] <=> $closeness[$b]);
            foreach ($indices as $offset => $index) {
                $result[$index] = $points[$offset];
            }
        }
        ksort($result);

        return array_values($result);
    }

    public function numerical(array $values, int $correctIndex): array
    {
        $target = $values[$correctIndex];
        $distances = array_map(fn ($value) => abs($value - $target), $values);
        $largest = max($distances);

        return array_map(fn ($distance) => $distance < 0.0001 ? 100 : min(99, (int) round(100 * (1 - $distance / $largest))), $distances);
    }
}
