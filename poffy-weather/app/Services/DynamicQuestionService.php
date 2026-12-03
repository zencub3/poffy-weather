<?php

namespace App\Services;

use App\Exceptions\NoEligibleWeatherRecord;
use App\Models\Location;
use App\Models\Question;
use InvalidArgumentException;
use RuntimeException;

class DynamicQuestionService
{
    private const VARIABLES = [
        'temperature_max',
        'temperature_min',
        'precipitation',
        'wind_speed_max',
        'wind_gusts_max',
    ];

    public function render(
        Question $question,
        Location $location
    ): array {
        if (!$question->is_dynamic) {
            return [
                'scenario' => $question->scenario,
                'explanation' => $question->explanation,
                'weather_date' => null,
            ];
        }

        $variable = $question->weather_variable;

        if (!in_array($variable, self::VARIABLES, true)) {
            throw new InvalidArgumentException(
                'Unsupported weather variable.'
            );
        }

        $query = $location->weatherRecords()
            ->whereBetween('date', [
                WeatherAnalysisService::START_DATE,
                WeatherAnalysisService::END_DATE,
            ])
            ->whereNotNull($variable);

        if ($question->minimum_value !== null) {
            $query->where(
                $variable,
                '>=',
                $question->minimum_value
            );
        }

        if ($question->maximum_value !== null) {
            $query->where(
                $variable,
                '<=',
                $question->maximum_value
            );
        }

        $record = $query
            ->inRandomOrder()
            ->first();

        if (!$record) {
            throw new NoEligibleWeatherRecord(
                'No suitable historical weather record.'
            );
        }

        $values = [
            '{location}' => $location->name,

            '{date}' => $record->date
                ->format('F j, Y'),
        ];

        foreach (self::VARIABLES as $field) {
            if ($record->{$field} !== null) {
                $values['{' . $field . '}'] =
                    number_format(
                        $record->{$field},
                        1,
                        '.',
                        ''
                    );
            }
        }

        $scenario = strtr(
            $question->scenario,
            $values
        );

        $explanation = strtr(
            $question->explanation,
            $values
        );

        if (
            preg_match('/\{[a-z_]+\}/i', $scenario) ||
            preg_match('/\{[a-z_]+\}/i', $explanation)
        ) {
            throw new RuntimeException(
                'Unresolved question template placeholder.'
            );
        }

        return [
            'scenario' => $scenario,
            'explanation' => $explanation,
            'weather_date' => $record->date
                ->toDateString(),
        ];
    }
}
