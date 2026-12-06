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
    $secondPayload['current']['apparent_temperature'] = 39;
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
    expect($second->questions[7]->scenario)->toContain('feels like 39.0°C')
        ->and($first->fresh()->questions[7]->scenario)->toContain('feels like 34.5°C');
    Http::assertSent(fn ($request) => $request['timezone'] === 'Asia/Manila' && $request['latitude'] == 18.3566 && $request['wind_speed_unit'] === 'kmh');
});

test('current mode uses the selected locality without an archive and requests fresh data on replay', function () {
    $location = Location::create([
        'psgc_code' => '0201520000', 'name' => 'Santa Ana', 'province' => 'Cagayan',
        'latitude' => 18.4693, 'longitude' => 122.1478,
    ]);
    $first = poffyCurrentWeatherPayload();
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
            $question->weather_context['preparedness'] &&
            str_contains($question->scenario, 'Open-Meteo estimate for Santa Ana')))->toBeTrue();

    $answers = [
        'LIVE-HEAT-PLAN' => 'Move the game to a cooler time or an indoor space and bring water.',
        'LIVE-RAIN-PLAN' => 'Check the latest local forecast and decide where to go if the weather changes.',
        'LIVE-WIND-PLAN' => 'Bring light items indoors and secure what you cannot move.',
        'LIVE-THUNDER-SHELTER' => 'Inside the nearby school building.',
        'LIVE-FLOODED-ROAD' => 'Turn back and take a safe route that avoids the floodwater.',
        'LIVE-HEAT-WATER' => 'Bring water and take regular drink breaks along the way.',
        'LIVE-THUNDER-RETURN' => 'Wait at least 30 minutes after the last thunder.',
        'LIVE-ADVISORY' => 'Check PAGASA or your local disaster office for a current advisory naming your area.',
        'LIVE-GO-BAG' => 'Drinking water, essential medicines, a flashlight and spare batteries.',
        'LIVE-EVACUATION' => 'Follow the barangay’s route and leave promptly for the designated shelter.',
    ];

    $this->get(route('home'))->assertSeeText('Continue Previous Quiz');
    $this->get(route('quiz.show', $attempt->uuid))->assertSeeText('Current Weather')
        ->assertSeeText('Question 1 of 10')->assertDontSee('choice_points');
    Http::assertSentCount(1);

    foreach ($attempt->questions as $question) {
        expect($question->choices[$question->correct_choice_index])->toBe($answers[$question->question_code])
            ->and(array_unique($question->choices))->toHaveCount(4)
            ->and(array_unique($question->choice_points))->toHaveCount(4)
            ->and($question->choice_points[$question->correct_choice_index])->toBe(max($question->choice_points));
        $this->post(route('quiz.answer', $attempt->uuid), [
            'question_id' => $question->id,
            'choice' => $question->correct_choice_index,
        ])->assertStatus(303);
    }

    $this->get(route('quiz.results', $attempt->uuid))->assertSeeText('Current Weather complete')
        ->assertSeeText('Aaron Clerf')->assertSeeText('Official safety guidance')
        ->assertSee('https://www.weather.gov/safety/lightning-tips');
    $this->post(route('quiz.replay', $attempt->uuid))->assertStatus(303);
    $replay = QuizAttempt::latest('id')->firstOrFail();
    $rain = $replay->questions->first();

    expect($replay->mode)->toBe(QuizAttempt::MODE_CURRENT)
        ->and($replay->location_id)->toBe($location->id)
        ->and($rain->question_code)->toBe('LIVE-RAIN-PLAN')
        ->and($rain->scenario)->toContain('1.20 mm of recent precipitation')
        ->and($rain->choices[$rain->correct_choice_index])->toBe('Check local road updates and choose a route that avoids the low spot if it is flooded.')
        ->and($attempt->fresh()->questions->firstWhere('question_code', 'LIVE-RAIN-PLAN')->scenario)->toContain('no recent precipitation');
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
        'missing' => $payload['current']['apparent_temperature'] = null,
        'units' => $payload['current_units']['wind_gusts_10m'] = 'm/s',
        'invalid rain' => $payload['current']['precipitation'] = -1,
    };
    Http::fake(['https://api.open-meteo.com/v1/forecast*' => Http::response($payload)]);
    expect(fn () => app(CurrentWeatherQuizService::class)->generate($this->location))->toThrow(CurrentWeatherUnavailable::class);
})->with(['stale', 'future', 'missing', 'units', 'invalid rain']);

test('thunderstorms put shelter first in both modes', function (bool $currentOnly) {
    $payload = poffyCurrentWeatherPayload();
    $payload['current']['weather_code'] = 95;
    $payload['current']['precipitation'] = 4;
    $payload['current']['wind_gusts_10m'] = 45;
    Http::fake(['https://api.open-meteo.com/v1/forecast*' => Http::response($payload)]);
    $questions = app(CurrentWeatherQuizService::class)->generate($this->location, $currentOnly);
    $question = $questions->first();

    expect($questions)->toHaveCount($currentOnly ? 10 : 3)
        ->and($question['code'])->toBe('LIVE-THUNDER-SHELTER')
        ->and($question['scenario'])->toContain('model indicates a thunderstorm')
        ->and($question['choices'][$question['correct_index']]['text'])->toBe('Inside the nearby school building.');
})->with([true, false]);
