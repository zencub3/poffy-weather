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
        if (! $question->is_dynamic) {
            return [
                'scenario' => $question->scenario,
                'explanation' => $question->explanation,
                'weather_date' => null,
            ];
        }

        $variable = $question->weather_variable;

        if (! in_array($variable, self::VARIABLES, true)) {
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

        $templates = implode(' ', [
            $question->scenario,
            $question->explanation,
            ...$question->choices->pluck('choice_text')->all(),
        ]);
        $needsRange = preg_match('/\{(temperature_range|temperature_midpoint|range_plus_two|range_minus_two)\}/', $templates);
        foreach (self::VARIABLES as $field) {
            if (str_contains($templates, '{'.$field.'}') || ($needsRange && in_array($field, ['temperature_max', 'temperature_min'], true))) {
                $query->whereNotNull($field);
            }
        }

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

        if (! $record) {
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
                $values['{'.$field.'}'] =
                    number_format(
                        $record->{$field},
                        1,
                        '.',
                        ''
                    );
            }
        }

        if ($needsRange) {
            $range = $record->temperature_max - $record->temperature_min;
            foreach ([
                'temperature_range' => $range,
                'temperature_midpoint' => ($record->temperature_max + $record->temperature_min) / 2,
                'range_plus_two' => $range + 2,
                'range_minus_two' => $range - 2,
            ] as $field => $value) {
                $values['{'.$field.'}'] = number_format($value, 1, '.', '');
            }
        }

        $choices = $question->choices->mapWithKeys(fn ($choice) => [
            $choice->id => strtr($choice->choice_text, $values),
        ])->all();

        if (count(array_unique($choices)) !== count($choices)) {
            throw new NoEligibleWeatherRecord('This record produces ambiguous answer choices.');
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
            preg_match('/\{[a-z_]+\}/i', implode(' ', $choices)) ||
            preg_match('/\{[a-z_]+\}/i', $scenario) ||
            preg_match('/\{[a-z_]+\}/i', $explanation)
        ) {
            throw new RuntimeException(
                'Unresolved question template placeholder.'
            );
        }

        return [
            'choices' => $choices,
            'scenario' => $scenario,
            'explanation' => $explanation,
            'weather_date' => $record->date
                ->toDateString(),
        ];
    }
}
