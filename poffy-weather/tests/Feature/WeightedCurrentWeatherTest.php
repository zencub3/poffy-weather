<?php

use App\Exceptions\CurrentWeatherUnavailable;
use App\Models\Location;
use App\Models\QuizAttempt;
use App\Services\ChoicePointsService;
use App\Services\CurrentWeatherQuizService;
use App\Services\QuizAttemptService;
use App\Services\QuizScoringService;
use Database\Seeders\QuestionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    Http::preventStrayRequests();
    $this->seed(QuestionSeeder::class);
    $this->location = Location::create([
        'psgc_code' => '0201504000', 'name' => 'Aparri', 'province' => 'Cagayan',
        'latitude' => 18.3566, 'longitude' => 121.6406,
    ]);
    $this->location->weatherRecords()->create([
        'date' => '2025-01-01', 'temperature_max' => 36, 'temperature_min' => 24,
        'precipitation' => 60, 'wind_speed_max' => 30, 'wind_gusts_max' => 45,
    ]);
});

test('every new play fetches current data and snapshots seven historical plus three latest questions', function () {
    $firstPayload = poffyCurrentWeatherPayload();
    $secondPayload = $firstPayload;
    $secondPayload['current']['temperature_2m'] = 32;
    Http::fake(['https://api.open-meteo.com/v1/forecast*' => Http::sequence()->push($firstPayload)->push($secondPayload)]);
    $service = app(QuizAttemptService::class);
    $player = (string) Str::uuid();
    $first = $service->start($this->location, $player);
    $saved = $first->questions->map(fn ($q) => [$q->choices, $q->choice_points, $q->weather_context])->all();

    expect($first->questions)->toHaveCount(10)
        ->and($first->questions->take(7)->every(fn ($q) => $q->weather_context['kind'] === 'historical'))->toBeTrue()
        ->and($first->questions->slice(7)->every(fn ($q) => $q->weather_context['kind'] === 'current'))->toBeTrue();
    $restored = $service->findOwnedAttempt($first->uuid, $player);
    expect($restored->questions->map(fn ($q) => [$q->choices, $q->choice_points, $q->weather_context])->all())->toBe($saved);
    Http::assertSentCount(1);
    $second = $service->start($this->location, $player);
    Http::assertSentCount(2);
    expect($second->questions[7]->weather_context['measurements']['temperature_2m'])->toBe(32)
        ->and($first->fresh()->questions[7]->weather_context['measurements']['temperature_2m'])->toBe(30);
    Http::assertSent(fn ($request) => $request['timezone'] === 'Asia/Manila' && $request['latitude'] == 18.3566 && $request['wind_speed_unit'] === 'kmh');
});

test('current mode uses the selected locality without an archive and requests fresh data on replay', function () {
    $location = Location::create([
        'psgc_code' => '0201520000', 'name' => 'Santa Ana', 'province' => 'Cagayan',
        'latitude' => 18.4693, 'longitude' => 122.1478,
    ]);
    $first = poffyCurrentWeatherPayload();
    $first['current_units'] += [
        'dew_point_2m' => '°C', 'cloud_cover' => '%', 'wind_gusts_10m' => 'km/h',
        'precipitation' => 'mm', 'pressure_msl' => 'hPa', 'visibility' => 'm', 'wind_direction_10m' => '°',
    ];
    $first['current'] += [
        'dew_point_2m' => 22, 'cloud_cover' => 98, 'wind_gusts_10m' => 25,
        'precipitation' => 0, 'pressure_msl' => 1011, 'visibility' => 23840, 'wind_direction_10m' => 350,
    ];
    $next = $first;
    $next['current']['precipitation'] = 1.2;
    Http::fake(['https://api.open-meteo.com/v1/forecast*' => Http::sequence()->push($first)->push($next)]);

    $this->get(route('home'))->assertSeeText('Santa Ana (current only)');
    $this->post(route('quiz.start'), ['location_id' => $location->id, 'mode' => 'invalid'])
        ->assertSessionHasErrors('mode');
    $this->post(route('quiz.start'), ['location_id' => $location->id, 'mode' => 'current'])
        ->assertStatus(303);
    $attempt = QuizAttempt::sole();

    expect($attempt->mode)->toBe(QuizAttempt::MODE_CURRENT)
        ->and($attempt->location_id)->toBe($location->id)
        ->and($attempt->questions->pluck('question_code')->unique())->toHaveCount(10)
        ->and($attempt->questions->every(fn ($question) => $question->question_id === null &&
            $question->weather_context['kind'] === 'current' &&
            str_contains($question->scenario, 'Open-Meteo update for Santa Ana')))->toBeTrue();

    $answers = [
        'LIVE-TEMP' => '4.5 °C', 'LIVE-HUMIDITY' => '20.0 percentage points', 'LIVE-WIND' => '5.0 m/s',
        'LIVE-DEW-POINT' => '8.0 °C', 'LIVE-CLOUD' => '2.0 %', 'LIVE-GUST' => '7.0 km/h',
        'LIVE-PRECIPITATION' => '0.0 L', 'LIVE-PRESSURE' => '101.1 kPa',
        'LIVE-VISIBILITY' => '23.8 km', 'LIVE-BEARING' => '10.0 °',
    ];

    $this->get(route('home'))->assertSeeText('Continue Previous Quiz');
    $this->get(route('quiz.show', $attempt->uuid))->assertSeeText('Current Weather')
        ->assertSeeText('Question 1 of 10')->assertDontSee('choice_points');
    Http::assertSentCount(1);

    foreach ($attempt->questions as $question) {
        expect($question->choices[$question->correct_choice_index])->toBe($answers[$question->question_code])
            ->and(array_unique($question->choices))->toHaveCount(4)
            ->and(array_unique($question->choice_points))->toHaveCount(4);
        $this->post(route('quiz.answer', $attempt->uuid), [
            'question_id' => $question->id,
            'choice' => $question->correct_choice_index,
        ])->assertStatus(303);
    }

    $this->get(route('quiz.results', $attempt->uuid))->assertSeeText('Current Weather complete')
        ->assertSeeText('Aaron Clerf')->assertSeeText('Weather data source');
    $this->post(route('quiz.replay', $attempt->uuid))->assertStatus(303);
    $replay = QuizAttempt::latest('id')->firstOrFail();
    $rain = $replay->questions->firstWhere('question_code', 'LIVE-PRECIPITATION');

    expect($replay->mode)->toBe(QuizAttempt::MODE_CURRENT)
        ->and($replay->location_id)->toBe($location->id)
        ->and($rain->choices[$rain->correct_choice_index])->toBe('12.0 L')
        ->and($attempt->fresh()->questions->firstWhere('question_code', 'LIVE-PRECIPITATION')->weather_context['measurements']['precipitation'])->toBe(0);
    Http::assertSentCount(2);
    Http::assertSent(fn ($request) => $request['latitude'] == 18.4693 &&
        $request['longitude'] == 122.1478 && $request['timezone'] === 'Asia/Manila' &&
        str_contains($request['current'], 'precipitation'));
});

test('closer choices always receive more saved points including within the same point band', function () {
    $service = app(ChoicePointsService::class);
    foreach ([[100, 81, 80, 0], [40, 39, 100, 10], [100, 65, 15, 5]] as $quality) {
        $points = $service->assign($quality);
        expect(array_unique($points))->toHaveCount(4);
        foreach ($points as $i => $value) {
            expect($value)->toBeBetween(11, 99);
            foreach ($points as $j => $other) {
                if ($quality[$i] > $quality[$j]) {
                    expect($value)->toBeGreaterThan($other);
                }
            }
        }
    }
    expect($service->numerical([10, 11, 13, 16], 0))->toBe([100, 83, 50, 0]);
});

test('points and measurements stay private during play and partial credit cannot earn the perfect rank', function () {
    fakePoffyCurrentWeather();
    $this->post(route('quiz.start'), ['location_id' => $this->location->id])->assertStatus(303);
    $attempt = QuizAttempt::sole();
    $this->get(route('quiz.show', $attempt->uuid))->assertOk()
        ->assertDontSee('choice_points')->assertDontSee('answer_closeness')->assertDontSee('measurements');
    $rawPoints = 0;
    foreach ($attempt->questions as $position => $question) {
        $qualities = $question->weather_context['answer_closeness'];
        $choice = $position === 7 ? array_search(max(array_filter($qualities, fn ($q) => $q < 100)), $qualities, true) : $question->correct_choice_index;
        $rawPoints += $question->pointsForChoice($choice);
        expect($question->toArray())->not->toHaveKey('choice_points')->not->toHaveKey('weather_context');
        $this->post(route('quiz.answer', $attempt->uuid), ['question_id' => $question->id, 'choice' => $choice, 'score' => 100, 'points' => 99999])->assertStatus(303);
    }
    $attempt->refresh();
    expect($attempt->correct_answers)->toBe(9)
        ->and($attempt->earnedPoints())->toBe($rawPoints)
        ->and($attempt->score)->toBeLessThan(100)
        ->and(app(QuizScoringService::class)->rank($attempt->score))->not->toBe('Aaron Clerf');
    $this->get(route('quiz.results', $attempt->uuid))->assertOk()->assertSeeText('points earned')->assertSeeText('Latest weather')->assertSeeText('Closeness score');
    Http::assertSentCount(1);
});

test('all exact answers earn a perfect normalized score with randomized raw points', function () {
    fakePoffyCurrentWeather();
    $attempt = app(QuizAttemptService::class)->start($this->location, (string) Str::uuid());
    foreach ($attempt->questions as $question) {
        expect($question->pointsForChoice($question->correct_choice_index))->toBeBetween(85, 99);
        $attempt = app(QuizScoringService::class)->answer($attempt, $question->id, $question->correct_choice_index);
    }
    expect($attempt->score)->toBe(100)
        ->and($attempt->earnedPoints())->toBe($attempt->possiblePoints())
        ->and(app(QuizScoringService::class)->rank($attempt->score))->toBe('Aaron Clerf');
});

test('older snapshots keep their original scoring', function () {
    fakePoffyCurrentWeather();
    $attempt = app(QuizAttemptService::class)->start($this->location, (string) Str::uuid());
    $attempt->questions()->update(['choice_points' => null]);
    foreach ($attempt->fresh()->questions as $position => $question) {
        $choice = $position === 0 ? ($question->correct_choice_index + 1) % 4 : $question->correct_choice_index;
        $attempt = app(QuizScoringService::class)->answer($attempt, $question->id, $choice);
    }
    expect($attempt->score)->toBe(90)->and($attempt->earnedPoints())->toBe(90)->and($attempt->possiblePoints())->toBe(100);
});

test('weather service failure leaves the unfinished round intact', function () {
    fakePoffyCurrentWeather();
    $this->post(route('quiz.start'), ['location_id' => $this->location->id])->assertStatus(303);
    $first = QuizAttempt::sole();
    Http::swap(new Factory);
    Http::preventStrayRequests();
    Http::fake(['https://api.open-meteo.com/v1/forecast*' => Http::response([], 503)]);
    $this->from(route('home'))->post(route('quiz.start'), ['location_id' => $this->location->id, 'mode' => 'current'])
        ->assertRedirect(route('home'))->assertSessionHasErrors('location_id')->assertSessionHasInput('mode', 'current');
    expect(QuizAttempt::count())->toBe(1)->and($first->fresh()->status)->toBe('in_progress');
});

test('unusable current weather is rejected instead of becoming a live quiz', function (string $fault) {
    $payload = poffyCurrentWeatherPayload();
    match ($fault) {
        'stale' => $payload['current']['time'] = now()->timezone('Asia/Manila')->subHours(3)->format('Y-m-d\TH:i'),
        'future' => $payload['current']['time'] = now()->timezone('Asia/Manila')->addHour()->format('Y-m-d\TH:i'),
        'missing' => $payload['current']['temperature_2m'] = null,
        'units' => $payload['current_units']['wind_speed_10m'] = 'm/s',
        'humidity' => $payload['current']['relative_humidity_2m'] = 120,
    };
    Http::fake(['https://api.open-meteo.com/v1/forecast*' => Http::response($payload)]);
    expect(fn () => app(CurrentWeatherQuizService::class)->generate($this->location))->toThrow(CurrentWeatherUnavailable::class);
})->with(['stale', 'future', 'missing', 'units', 'humidity']);

test('current arithmetic uses the same rounded operands the player sees', function () {
    $payload = poffyCurrentWeatherPayload();
    $payload['current']['temperature_2m'] = 30.04;
    $payload['current']['apparent_temperature'] = 34.46;
    Http::fake(['https://api.open-meteo.com/v1/forecast*' => Http::response($payload)]);
    $question = app(CurrentWeatherQuizService::class)->generate($this->location)->first();
    expect($question['scenario'])->toContain('30.0°C', '34.5°C')
        ->and($question['choices'][$question['correct_index']]['text'])->toBe('4.5 °C');
});
