<?php

use App\Models\Location;
use App\Models\Question;
use App\Models\QuizAttempt;
use App\Services\QuizAttemptService;
use App\Services\QuizScoringService;
use Database\Seeders\QuestionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    fakePoffyCurrentWeather();
    $this->withoutVite();
    $this->seed(QuestionSeeder::class);

    $this->location = Location::create([
        'psgc_code' => '0201504000',
        'name' => 'Aparri',
        'province' => 'Cagayan',
        'latitude' => 18.3566, 'longitude' => 121.6406,
    ]);
    $this->location->weatherRecords()->create([
        'date' => '2024-08-03', 'temperature_max' => 35, 'temperature_min' => 24,
        'precipitation' => 70, 'wind_speed_max' => 30, 'wind_gusts_max' => 55,
    ]);
});

test('the homepage loads localities and resumes the current guest quiz', function () {
    Question::query()->update(['is_active' => true]);

    $this->get(route('home'))->assertOk()
        ->assertSee('Small paws.')
        ->assertSee('Aparri')
        ->assertSee('Meet the ranks')
        ->assertDontSee('Continue Previous Quiz');

    $this->from(route('home'))->post(route('quiz.start'), ['location_id' => 999])
        ->assertRedirect(route('home'))->assertSessionHasErrors('location_id');

    $this->post(route('quiz.start'), ['location_id' => $this->location->id])->assertStatus(303);
    $attempt = QuizAttempt::sole();

    expect($attempt->questions)->toHaveCount(10)
        ->and($attempt->questions->pluck('question_code')->unique())->toHaveCount(10)
        ->and($attempt->questions->whereNotNull('question_id'))->toHaveCount(7)
        ->and($attempt->questions->whereNull('question_id'))->toHaveCount(3);

    $this->get(route('home'))->assertOk()
        ->assertSee('Continue Previous Quiz')
        ->assertSee(route('quiz.show', $attempt->uuid));

    $this->post(route('quiz.start'), ['location_id' => $this->location->id])->assertStatus(303);
    $secondRound = QuizAttempt::latest('id')->firstOrFail();

    expect($secondRound->questions)->toHaveCount(10)
        ->and($secondRound->questions->pluck('question_code')->unique())->toHaveCount(10)
        ->and($secondRound->questions->pluck('question_code')->intersect($attempt->questions->pluck('question_code')))
        ->toHaveCount(3);
});

test('a historical quiz persists its order, scores answers and prioritizes unseen questions on replay', function () {
    Question::query()->update(['is_active' => true]);
    // Hold six historical templates back so replay must prioritize newly available ones.
    $heldBack = Question::query()->orderBy('id')->pluck('id')->slice(10);
    Question::query()->whereKey($heldBack)->update(['is_active' => false]);

    $this->post(route('quiz.start'), ['location_id' => $this->location->id])->assertStatus(303);
    $attempt = QuizAttempt::sole();
    $url = route('quiz.show', $attempt->uuid);
    $resultUrl = route('quiz.results', $attempt->uuid);
    $answerUrl = route('quiz.answer', $attempt->uuid);

    expect($attempt->questions->pluck('question_code')->unique())->toHaveCount(10)
        ->and($attempt->questions->pluck('scenario')->implode(' '))->toContain('August 3, 2024');

    $this->get($resultUrl)->assertRedirect($url);

    foreach ($attempt->questions as $index => $snapshot) {
        $page = $this->get($url)->assertOk()
            ->assertSeeText('Question '.($index + 1).' of 10')
            ->assertSeeText($snapshot->scenario)
            ->assertSeeTextInOrder($snapshot->choices)
            ->assertDontSeeText($snapshot->explanation)
            ->assertDontSee('correct_choice_index')
            ->assertDontSee('choice_points')
            ->assertDontSee('answer_closeness')
            ->assertDontSee($attempt->player_token)
            ->assertSeeText($index === 9 ? 'Finish Quiz' : 'Next Question');

        if ($index === 1) {
            $this->get($url)->assertContent($page->getContent());
        }

        $choice = $index < 8 ? $snapshot->correct_choice_index : ($snapshot->correct_choice_index + 1) % 4;
        $this->post($answerUrl, ['question_id' => $snapshot->id, 'choice' => $choice, 'score' => 100])
            ->assertStatus(303)
            ->assertRedirect($index === 9 ? $resultUrl : $url);

        expect($snapshot->fresh()->selected_choice_index)->toBe($choice);
    }

    $expectedScore = (int) floor($attempt->fresh()->earnedPoints() * 100 / $attempt->possiblePoints());
    expect($attempt->fresh()->score)->toBe($expectedScore)
        ->and($attempt->fresh()->correct_answers)->toBe(8)
        ->and($attempt->fresh()->completed_at)->not->toBeNull();
    $this->get($url)->assertRedirect($resultUrl);
    $results = $this->get($resultUrl)->assertOk()
        ->assertSeeText(app(QuizScoringService::class)->rank($expectedScore))
        ->assertSeeText('80%')
        ->assertSeeText($expectedScore.' / 100')
        ->assertSeeText('Choose Another Municipality');

    foreach ($attempt->questions as $snapshot) {
        $snapshot->refresh();
        $results->assertSeeText($snapshot->explanation)
            ->assertSeeText($snapshot->choices[$snapshot->selected_choice_index])
            ->assertSeeText($snapshot->choices[$snapshot->correct_choice_index]);
    }

    $released = $heldBack->take(5);
    Question::query()->whereKey($released)->update(['is_active' => true]);
    $this->post(route('quiz.replay', $attempt->uuid))->assertStatus(303);
    $next = QuizAttempt::latest('id')->firstOrFail();

    expect($next->uuid)->not->toBe($attempt->uuid)
        ->and($next->location_id)->toBe($attempt->location_id)
        ->and($next->score)->toBe(0)
        ->and($next->questions->whereNotNull('answered_at'))->toBeEmpty()
        ->and($next->questions->pluck('question_code')->unique())->toHaveCount(10)
        ->and($next->questions->pluck('question_id')->intersect($released)->count())->toBeGreaterThanOrEqual(4)
        ->and($attempt->fresh()->isCompleted())->toBeTrue();
});

test('answer submissions reject invalid, out of order, duplicate, and foreign questions', function () {
    Question::query()->update(['is_active' => true]);
    $this->post(route('quiz.start'), ['location_id' => $this->location->id])->assertStatus(303);
    $attempt = QuizAttempt::sole();
    $foreign = app(QuizAttemptService::class)->start($this->location, (string) Str::uuid());
    [$first, $second] = $attempt->questions;
    $answerUrl = route('quiz.answer', $attempt->uuid);

    $this->postJson($answerUrl, ['question_id' => $first->id, 'choice' => 4])
        ->assertUnprocessable()->assertJsonValidationErrors('choice');
    $this->postJson($answerUrl, ['question_id' => $first->id, 'choice' => -1])
        ->assertUnprocessable()->assertJsonValidationErrors('choice');
    foreach ([$second->id, $foreign->questions->first()->id] as $questionId) {
        $this->postJson($answerUrl, ['question_id' => $questionId, 'choice' => 0])
            ->assertUnprocessable()->assertJsonValidationErrors('answer');
    }
    expect($attempt->fresh()->questions->whereNotNull('answered_at'))->toBeEmpty();

    $answer = ['question_id' => $first->id, 'choice' => $first->correct_choice_index];
    $this->post($answerUrl, $answer)->assertStatus(303);
    $this->postJson($answerUrl, $answer)->assertUnprocessable()->assertJsonValidationErrors('answer');
    expect($attempt->fresh()->score)->toBe((int) floor($first->pointsForChoice($first->correct_choice_index) * 100 / $attempt->possiblePoints()))
        ->and($attempt->fresh()->questions->whereNotNull('answered_at'))->toHaveCount(1);
});

test('guest ownership applies to question, result, answer, and replay routes', function () {
    Question::query()->update(['is_active' => true]);
    $attempt = app(QuizAttemptService::class)->start($this->location, (string) Str::uuid());

    $this->get(route('quiz.show', $attempt->uuid))->assertNotFound();
    $this->get(route('quiz.results', $attempt->uuid))->assertNotFound();
    $this->post(route('quiz.answer', $attempt->uuid), [
        'question_id' => $attempt->questions->first()->id,
        'choice' => 0,
    ])->assertNotFound();
    $this->post(route('quiz.replay', $attempt->uuid))->assertNotFound();
    $this->assertDatabaseCount('quiz_attempts', 1);
});

test('drafts require local opt in and quiz forms require CSRF protection', function () {
    Question::query()->update(['is_active' => false]);
    config(['poffy.allow_draft_questions' => true]);
    app()->instance('env', 'production');

    $this->from(route('home'))->post(route('quiz.start'), ['location_id' => $this->location->id])
        ->assertStatus(419);

    $token = Str::random(40);
    $this->withSession(['_token' => $token]);
    $payload = ['location_id' => $this->location->id, '_token' => $token];
    $this->from(route('home'))->post(route('quiz.start'), $payload)
        ->assertRedirect(route('home'))->assertSessionHasErrors('location_id');
    $this->assertDatabaseCount('quiz_attempts', 0);

    app()->instance('env', 'local');
    $this->get(route('home'))->assertSeeText('Local demo includes draft questions pending review.');
    $this->post(route('quiz.start'), $payload)->assertStatus(303);
    $this->assertDatabaseCount('quiz_attempts', 1);
});

test('solo start requests are throttled', function () {
    for ($request = 0; $request < 10; $request++) {
        $this->postJson(route('quiz.start'))->assertUnprocessable();
    }

    $this->postJson(route('quiz.start'))->assertTooManyRequests();
});

test('score thresholds award the expected cat ranks', function (int $score, string $rank) {
    expect(app(QuizScoringService::class)->rank($score))->toBe($rank);
})->with([
    [100, 'Aaron Clerf'],
    [90, 'Weather Guardian'],
    [80, 'Weather Guardian'],
    [70, 'Weather Explorer'],
    [60, 'Weather Explorer'],
    [50, 'Curious Kitten'],
    [40, 'Curious Kitten'],
    [30, 'Little Learner'],
    [0, 'Little Learner'],
]);

test('localities without archive records cannot start a practice fallback', function () {
    $this->location->weatherRecords()->delete();
    $this->get(route('home'))->assertOk()
        ->assertSeeText('No localities have historical weather data loaded yet.')
        ->assertDontSee('<option value="'.$this->location->id.'"', false);
    $this->from(route('home'))->post(route('quiz.start'), ['location_id' => $this->location->id])
        ->assertRedirect(route('home'))->assertSessionHasErrors('location_id');
    $this->assertDatabaseCount('quiz_attempts', 0);
});
