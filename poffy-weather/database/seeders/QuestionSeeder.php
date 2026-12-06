<?php

namespace Database\Seeders;

use App\Models\Question;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

class QuestionSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('data/questions.json');

        if (! File::exists($path)) {
            throw new RuntimeException(
                'Question bank JSON file is missing.'
            );
        }

        $questions = json_decode(
            File::get($path),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        if (! is_array($questions) || empty($questions)) {
            throw new RuntimeException(
                'Question bank is empty or invalid.'
            );
        }

        $codes = [];

        DB::transaction(function () use ($questions, &$codes) {
            // Retain old rows for saved-round references, but retire removed templates.
            Question::whereNotIn('code', array_column($questions, 'code'))
                ->update(['is_active' => false]);
            foreach ($questions as $data) {
                $code = $data['code'] ?? '';
                $choices = $data['choices'] ?? [];

                if (
                    empty($code) ||
                    empty($data['scenario']) ||
                    empty($data['explanation']) ||
                    in_array($code, $codes, true) ||
                    ! in_array($data['category'] ?? '', [
                        'heat',
                        'rainfall',
                        'strong_wind',
                        'general',
                    ], true) ||
                    ! in_array($data['difficulty'] ?? '', [
                        'easy',
                        'medium',
                        'hard',
                    ], true) ||
                    count($choices) !== 4
                ) {
                    throw new RuntimeException(
                        "Invalid question: {$code}"
                    );
                }

                foreach ($choices as $choice) {
                    if (isset($choice['closeness']) && (! is_int($choice['closeness']) || $choice['closeness'] < 0 || $choice['closeness'] > 100 || ($choice['is_correct'] ? $choice['closeness'] !== 100 : $choice['closeness'] === 100))) {
                        throw new RuntimeException("Invalid answer closeness: {$code}");
                    }
                    if (
                        empty($choice['choice_text']) ||
                        ! is_bool($choice['is_correct'] ?? null)
                    ) {
                        throw new RuntimeException(
                            "Invalid choice: {$code}"
                        );
                    }
                }

                if (
                    collect($choices)
                        ->whereStrict('is_correct', true)
                        ->count() !== 1 ||
                    collect($choices)
                        ->pluck('choice_text')
                        ->unique()
                        ->count() !== 4
                ) {
                    throw new RuntimeException(
                        "Invalid answer choices: {$code}"
                    );
                }

                if (
                    ($data['is_active'] ?? false) === true &&
                    empty($data['source_url'])
                ) {
                    throw new RuntimeException(
                        "Active question requires a source: {$code}"
                    );
                }

                $codes[] = $code;

                if ($data['is_dynamic'] ?? false) {
                    $allowedVariables = [
                        'temperature_max',
                        'temperature_min',
                        'precipitation',
                        'wind_speed_max',
                        'wind_gusts_max',
                    ];

                    if (! in_array(
                        $data['weather_variable'] ?? '',
                        $allowedVariables,
                        true
                    )) {
                        throw new RuntimeException(
                            "Invalid weather variable: {$code}"
                        );
                    }

                    foreach (['minimum_value', 'maximum_value'] as $field) {
                        if (
                            isset($data[$field]) &&
                            ! is_numeric($data[$field])
                        ) {
                            throw new RuntimeException(
                                "Invalid weather constraint: {$code}"
                            );
                        }
                    }

                    if (
                        isset($data['minimum_value'], $data['maximum_value']) &&
                        $data['minimum_value'] > $data['maximum_value']
                    ) {
                        throw new RuntimeException(
                            "Invalid weather range: {$code}"
                        );
                    }
                }

                $question = Question::updateOrCreate(
                    ['code' => $code],
                    [
                        'category' => $data['category'],
                        'difficulty' => $data['difficulty'],
                        'scenario' => $data['scenario'],
                        'explanation' => $data['explanation'],
                        'source_url' => $data['source_url'] ?? null,
                        'is_active' => $data['is_active'] ?? false,

                        'is_dynamic' => $data['is_dynamic'] ?? false,
                        'weather_variable' => $data['weather_variable'] ?? null,
                        'minimum_value' => $data['minimum_value'] ?? null,
                        'maximum_value' => $data['maximum_value'] ?? null,
                    ]
                );

                foreach ($choices as $choice) {
                    $question->choices()->updateOrCreate(
                        ['choice_text' => $choice['choice_text']],
                        ['is_correct' => $choice['is_correct'], 'closeness' => $choice['closeness'] ?? null]
                    );
                }

                $question->choices()
                    ->whereNotIn(
                        'choice_text',
                        array_column($choices, 'choice_text')
                    )
                    ->delete();
            }
        });

        $this->command?->info(
            count($questions).' questions successfully seeded.'
        );
    }
}
