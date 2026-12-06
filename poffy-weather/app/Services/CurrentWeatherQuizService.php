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
    private const BASE_VARIABLES = [
        'temperature_2m' => ['°C', -100, 80],
        'apparent_temperature' => ['°C', -150, 150],
        'relative_humidity_2m' => ['%', 0, 100],
        'wind_speed_10m' => ['km/h', 0, 500],
    ];

    private const EXTRA_VARIABLES = [
        'dew_point_2m' => ['°C', -100, 80],
        'cloud_cover' => ['%', 0, 100],
        'wind_gusts_10m' => ['km/h', 0, 500],
        'precipitation' => ['mm', 0, 500],
        'pressure_msl' => ['hPa', 800, 1150],
        'visibility' => ['m', 0, INF],
        'wind_direction_10m' => ['°', 0, 360],
    ];

    public function generate(Location $location, bool $currentOnly = false): Collection
    {
        $variables = $currentOnly ? self::BASE_VARIABLES + self::EXTRA_VARIABLES : self::BASE_VARIABLES;

        try {
            if ($location->latitude === null || $location->longitude === null || abs($location->latitude) > 90 || abs($location->longitude) > 180) {
                throw new CurrentWeatherUnavailable('The locality has no valid coordinates.');
            }
            $response = Http::timeout(config('services.open_meteo.timeout', 15))
                ->get(config('services.open_meteo.current_url'), [
                    'latitude' => $location->latitude,
                    'longitude' => $location->longitude,
                    'current' => implode(',', array_keys($variables)),
                    'temperature_unit' => 'celsius', 'wind_speed_unit' => 'kmh', 'timezone' => 'Asia/Manila',
                    'precipitation_unit' => 'mm',
                    'forecast_days' => 1,
                ])->throw();
            $current = $response->json('current');
            $units = $response->json('current_units');
            foreach ($variables as $field => [$unit, $min, $max]) {
                $value = $current[$field] ?? null;
                if (! is_numeric($value) || ! is_finite((float) $value) || ($units[$field] ?? null) !== $unit) {
                    throw new CurrentWeatherUnavailable('Current weather measurements are incomplete.');
                }
                if ($value < $min || $value > $max) {
                    throw new CurrentWeatherUnavailable('Current weather measurements are invalid.');
                }
            }
            $date = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $current['time'] ?? '', 'Asia/Manila');
            if (! $date || $date->format('Y-m-d\TH:i') !== $current['time'] || ($response->json('timezone') !== 'Asia/Manila') || $date->lt(now()->subMinutes(90)) || $date->gt(now()->addMinutes(15))) {
                throw new CurrentWeatherUnavailable('Current weather is out of date.');
            }
        } catch (Throwable $exception) {
            throw new CurrentWeatherUnavailable('The latest weather update is unavailable. Please try starting the round again shortly.', previous: $exception);
        }

        $time = $date->format('M j, Y, g:i A').' (Asia/Manila)';
        $operands = array_map(fn ($value) => round((float) $value, 1), array_intersect_key($current, $variables));
        $temperature = $this->format($operands['temperature_2m']);
        $apparent = $this->format($operands['apparent_temperature']);
        $humidity = $this->format($operands['relative_humidity_2m']);
        $wind = $this->format($operands['wind_speed_10m']);
        $prefix = "Open-Meteo update for {$location->name} at {$time}. ";
        $context = ['kind' => 'current', 'measured_at' => $date->toIso8601String(), 'fetched_at' => now()->toIso8601String(), 'measurements' => $current, 'quiz_values' => $operands];

        $questions = collect([
            $this->question('LIVE-TEMP', 'heat', $prefix."Air temperature is {$temperature}°C and apparent temperature is {$apparent}°C. What is apparent temperature minus air temperature, rounded to one decimal?", round($operands['apparent_temperature'] - $operands['temperature_2m'], 1), '°C', 0.5, null, "Subtract {$temperature} from {$apparent}. A negative answer means the apparent temperature is lower.", $context, 'hard'),
            $this->question('LIVE-HUMIDITY', 'general', $prefix."Relative humidity is {$humidity}%. How many percentage points below 100% is that?", round(100 - $operands['relative_humidity_2m'], 1), 'percentage points', 1, [0, 100], "Subtract {$humidity} from 100. This is a difference in percentage points, not a percentage change.", $context, $currentOnly ? 'easy' : 'hard'),
            $this->question('LIVE-WIND', 'strong_wind', $prefix."Wind speed is {$wind} km/h. Approximately how many meters per second is that, rounded to one decimal? (1 m/s = 3.6 km/h.)", round($operands['wind_speed_10m'] / 3.6, 1), 'm/s', 0.5, [0, INF], "Divide {$wind} by 3.6 to convert km/h to m/s.", $context, 'hard'),
        ]);

        if (! $currentOnly) {
            return $questions;
        }

        $dewPoint = $this->format($operands['dew_point_2m']);
        $cloud = $this->format($operands['cloud_cover']);
        $gust = $this->format($operands['wind_gusts_10m']);
        $pressure = $this->format($operands['pressure_msl']);
        $direction = $this->format($operands['wind_direction_10m']);

        return $questions->concat([
            $this->question('LIVE-DEW-POINT', 'heat', $prefix."The air is {$temperature}°C and the dew point is {$dewPoint}°C. How many degrees does the air temperature exceed the dew point by? Use a negative value if the air temperature is lower.", round($operands['temperature_2m'] - $operands['dew_point_2m'], 1), '°C', 0.5, null, "Subtract the dew point ({$dewPoint}°C) from the air temperature ({$temperature}°C). A smaller gap means the air is closer to saturation.", $context),
            $this->question('LIVE-CLOUD', 'general', $prefix."Modeled cloud cover is {$cloud}%. What percentage of the sky is estimated to be free of clouds?", round(100 - $operands['cloud_cover'], 1), '%', 1, [0, 100], "Subtract the cloud cover ({$cloud}%) from 100%.", $context, 'easy'),
            $this->question('LIVE-GUST', 'strong_wind', $prefix."The wind speed is {$wind} km/h and the reported gust is {$gust} km/h. What is the difference between these speeds?", round(abs($operands['wind_gusts_10m'] - $operands['wind_speed_10m']), 1), 'km/h', 1, [0, INF], "Subtract the smaller speed from the larger. A gust describes a short peak in wind speed.", $context),
            $this->question('LIVE-PRECIPITATION', 'rainfall', $prefix."The model reports {$this->format($operands['precipitation'])} mm of precipitation. If that depth fell evenly over 10 m², how many liters would it equal? (1 mm over 1 m² equals 1 liter.)", $operands['precipitation'] * 10, 'L', max(0.5, round($operands['precipitation'] * 0.6, 1)), [0, INF], 'Multiply the depth in millimeters by the area in square meters to get the volume in liters.', $context),
            $this->question('LIVE-PRESSURE', 'general', $prefix."The model’s sea-level pressure is {$pressure} hPa. What is that in kilopascals, rounded to one decimal? (1 kPa = 10 hPa.)", round($operands['pressure_msl'] / 10, 1), 'kPa', 0.3, [0, INF], "Divide {$pressure} by 10 to convert hPa to kPa.", $context),
            $this->question('LIVE-VISIBILITY', 'general', $prefix."The model estimates visibility at {$this->format($operands['visibility'])} m. How far is that in kilometers, rounded to one decimal?", round($operands['visibility'] / 1000, 1), 'km', max(0.5, round($operands['visibility'] / 20000, 1)), [0, INF], 'Divide the visibility in meters by 1,000 to get kilometers.', $context),
            $this->question('LIVE-BEARING', 'strong_wind', $prefix."The reported wind direction is {$direction}°. What is the smaller angle between that bearing and due north (0° or 360°)?", round(min($operands['wind_direction_10m'], 360 - $operands['wind_direction_10m']), 1), '°', 2, [0, 180], "Compare {$direction}° with 360° minus {$direction}°. Use the smaller angle.", $context, 'hard'),
        ])->shuffle()->values();
    }

    private function question(string $code, string $category, string $scenario, float $target, string $unit, float $step, ?array $bounds, string $explanation, array $context, string $difficulty = 'medium'): array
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
        $choices = collect($values)->map(fn ($value, $index) => ['id' => $index, 'text' => $this->format($value).' '.$unit, 'value' => $value])->shuffle()->values()->all();
        $correctIndex = array_search(0, array_column($choices, 'id'), true);

        return [
            'id' => null, 'code' => $code, 'category' => $category, 'difficulty' => $difficulty,
            'scenario' => $scenario, 'explanation' => $explanation.' The answer is '.$this->format($target).' '.$unit.'.',
            'choices' => $choices, 'correct_index' => $correctIndex,
            'closeness' => app(ChoicePointsService::class)->numerical(array_column($choices, 'value'), $correctIndex),
            'source_url' => 'https://open-meteo.com/en/docs', 'weather_context' => $context,
        ];
    }

    private function format(float $value): string
    {
        return number_format($value, 1, '.', '');
    }
}
