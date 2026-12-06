<?php

namespace App\Services;

use App\Models\Location;

class WeatherFunFactService
{
    public function forLocation(Location $location): array
    {
        $facts = [];
        foreach ([
            ['temperature_max', 'Warmest modeled day', '°C'],
            ['precipitation', 'Wettest modeled day', 'mm'],
            ['wind_gusts_max', 'Highest modeled gust', 'km/h'],
        ] as [$field, $title, $unit]) {
            $record = $location->weatherRecords()->whereBetween('date', [WeatherAnalysisService::START_DATE, WeatherAnalysisService::END_DATE])
                ->whereNotNull($field)->orderByDesc($field)->orderBy('date')->first();
            if ($record) {
                $facts[] = ['title' => $title, 'value' => number_format($record->{$field}, 1), 'unit' => $unit,
                    'date' => $record->date->format('F j, Y'), 'location' => $location->name,
                    'source' => 'https://open-meteo.com/en/docs/historical-weather-api'];
            }
        }

        return $facts;
    }
}
