<?php

namespace App\Services;

use App\Exceptions\CurrentWeatherUnavailable;
use App\Models\Location;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Throwable;

class CurrentWeatherQuizService
{
    public function generate(Location $location): Collection
    {
        try {
            if ($location->latitude === null || $location->longitude === null || abs($location->latitude) > 90 || abs($location->longitude) > 180) {
                throw new CurrentWeatherUnavailable('The locality has no valid coordinates.');
            }
            $response = Http::timeout(config('services.open_meteo.timeout', 15))
                ->get(config('services.open_meteo.current_url'), [
                    'latitude' => $location->latitude,
                    'longitude' => $location->longitude,
                    'current' => 'temperature_2m,apparent_temperature,relative_humidity_2m,wind_speed_10m',
                    'temperature_unit' => 'celsius', 'wind_speed_unit' => 'kmh', 'timezone' => 'Asia/Manila',
                    'forecast_days' => 1,
                ])->throw();
            $current = $response->json('current');
            $units = $response->json('current_units');
            foreach (['temperature_2m' => '°C', 'apparent_temperature' => '°C', 'relative_humidity_2m' => '%', 'wind_speed_10m' => 'km/h'] as $field => $unit) {
                if (! is_numeric($current[$field] ?? null) || ! is_finite((float) $current[$field]) || ($units[$field] ?? null) !== $unit) {
                    throw new CurrentWeatherUnavailable('Current weather measurements are incomplete.');
                }
            }
            if ($current['relative_humidity_2m'] < 0 || $current['relative_humidity_2m'] > 100 || $current['wind_speed_10m'] < 0 || $current['wind_speed_10m'] > 500 || $current['temperature_2m'] < -100 || $current['temperature_2m'] > 80 || abs($current['apparent_temperature']) > 150) {
                throw new CurrentWeatherUnavailable('Current weather measurements are invalid.');
            }
            $date = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $current['time'] ?? '', 'Asia/Manila');
            if (! $date || $date->format('Y-m-d\TH:i') !== $current['time'] || ($response->json('timezone') !== 'Asia/Manila') || $date->lt(now()->subMinutes(90)) || $date->gt(now()->addMinutes(15))) {
                throw new CurrentWeatherUnavailable('Current weather is out of date.');
            }
        } catch (Throwable $exception) {
            throw new CurrentWeatherUnavailable('The latest weather update is unavailable. Please try starting the round again shortly.', previous: $exception);
        }

        $time = $date->format('M j, Y, g:i A').' (Asia/Manila)';
        $operands = array_map(fn ($value) => round((float) $value, 1), array_intersect_key($current, array_flip(['temperature_2m', 'apparent_temperature', 'relative_humidity_2m', 'wind_speed_10m'])));
        $temperature = number_format($operands['temperature_2m'], 1);
        $apparent = number_format($operands['apparent_temperature'], 1);
        $humidity = number_format($operands['relative_humidity_2m'], 1);
        $wind = number_format($operands['wind_speed_10m'], 1);
        $prefix = "Latest modeled update for {$location->name} at {$time}. ";
        $context = ['kind' => 'current', 'measured_at' => $date->toIso8601String(), 'fetched_at' => now()->toIso8601String(), 'measurements' => $current, 'quiz_values' => $operands];

        return collect([
            $this->question('LIVE-TEMP', 'heat', $prefix."Air temperature is {$temperature}°C and apparent temperature is {$apparent}°C. What is apparent temperature minus air temperature, rounded to one decimal?", round($operands['apparent_temperature'] - $operands['temperature_2m'], 1), '°C', 0.5, null, "Subtract {$temperature} from {$apparent}. A negative answer means the apparent temperature is lower.", $context),
            $this->question('LIVE-HUMIDITY', 'general', $prefix."Relative humidity is {$humidity}%. How many percentage points below 100% is that?", round(100 - $operands['relative_humidity_2m'], 1), 'percentage points', 1, [0, 100], "Subtract {$humidity} from 100. This is a difference in percentage points, not a percentage change.", $context),
            $this->question('LIVE-WIND', 'strong_wind', $prefix."Wind speed is {$wind} km/h. Approximately how many meters per second is that, rounded to one decimal? (1 m/s = 3.6 km/h.)", round($operands['wind_speed_10m'] / 3.6, 1), 'm/s', 0.5, [0, INF], "Divide {$wind} by 3.6 to convert km/h to m/s.", $context),
        ]);
    }

    private function question(string $code, string $category, string $scenario, float $target, string $unit, float $step, ?array $bounds, string $explanation, array $context): array
    {
        $values = [$target];
        foreach ([1, 3, 6] as $distance) {
            $offset = $distance * $step * (random_int(0, 1) ? 1 : -1);
            $candidate = $target + $offset;
            if ($bounds && ($candidate < $bounds[0] || $candidate > $bounds[1])) {
                $candidate = $target - $offset;
            }
            $values[] = round($candidate, 1);
        }
        $choices = collect($values)->map(fn ($value, $index) => ['id' => $index, 'text' => number_format($value, 1, '.', '').' '.$unit, 'value' => $value])->shuffle()->values()->all();
        $correctIndex = array_search(0, array_column($choices, 'id'), true);

        return [
            'id' => null, 'code' => $code, 'category' => $category, 'difficulty' => 'hard',
            'scenario' => $scenario, 'explanation' => $explanation.' The answer is '.number_format($target, 1, '.', '').' '.$unit.'.',
            'choices' => $choices, 'correct_index' => $correctIndex,
            'closeness' => app(ChoicePointsService::class)->numerical(array_column($choices, 'value'), $correctIndex),
            'source_url' => 'https://open-meteo.com/en/docs', 'weather_context' => $context,
        ];
    }
}
