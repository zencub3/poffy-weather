<?php

namespace App\Http\Controllers;

use App\Exceptions\CurrentWeatherUnavailable;
use App\Exceptions\InsufficientQuizQuestions;
use App\Models\Location;
use App\Models\QuizAttempt;
use App\Models\WeatherRecord;
use App\Services\QuizAttemptService;
use App\Services\QuizScoringService;
use App\Services\WeatherAnalysisService;
use App\Services\WeatherFunFactService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class QuizController extends Controller
{
    public function __construct(
        private QuizAttemptService $attempts,
        private QuizScoringService $scoring,
    ) {}

    public function home(): Response
    {
        $coverage = WeatherRecord::query()
            ->whereBetween('date', [WeatherAnalysisService::START_DATE, WeatherAnalysisService::END_DATE])
            ->toBase()
            ->selectRaw('min(date) as first_date, max(date) as last_date')
            ->first();

        return response()->view('pages.home', [
            'locations' => Location::query()
                ->select(['id', 'name'])
                ->where('province', 'Cagayan')
                ->whereBetween('latitude', [-90, 90])
                ->whereBetween('longitude', [-180, 180])
                ->withExists(['weatherRecords as has_archive' => fn ($query) => $query
                    ->whereBetween('date', [WeatherAnalysisService::START_DATE, WeatherAnalysisService::END_DATE])])
                ->orderBy('name')->get(),
            'currentAttempt' => $this->attempts->currentAttempt($this->attempts->playerToken()),
            'draftsAllowed' => $this->draftsAllowed(),
            'coverage' => $coverage,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function start(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'location_id' => ['required', 'integer', Rule::exists('locations', 'id')->where('province', 'Cagayan')],
            'mode' => ['sometimes', 'required', Rule::in([QuizAttempt::MODE_MIXED, QuizAttempt::MODE_CURRENT])],
        ]);

        return $this->startAt(
            Location::findOrFail($data['location_id']),
            $data['mode'] ?? QuizAttempt::MODE_MIXED,
            'home',
        );
    }

    public function show(string $uuid): Response|RedirectResponse
    {
        $attempt = $this->ownedAttempt($uuid);

        if ($attempt->isExpired()) {
            $attempt->update(['status' => 'abandoned']);

            return to_route('home')->with('notice', 'A new Philippine day has begun. Start a fresh weather round.');
        }

        if ($attempt->isCompleted()) {
            return to_route('quiz.results', $uuid);
        }

        if ($attempt->status !== 'in_progress') {
            return to_route('home')->with('notice', 'That quiz was replaced by a newer round.');
        }

        $question = $attempt->questions->firstWhere('answered_at', null);
        abort_if($question === null, 404);

        return response()->view('pages.quiz', [
            'uuid' => $attempt->uuid,
            'municipality' => $attempt->location->name,
            'total' => $attempt->total_questions,
            'position' => $question->position,
            'answered' => $attempt->questions->whereNotNull('answered_at')->count(),
            'question' => $question->only(['id', 'category', 'difficulty', 'scenario', 'choices']),
            'section' => $question->weather_context['kind'] ?? 'historical',
            'currentOnly' => $attempt->mode === QuizAttempt::MODE_CURRENT,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function answer(Request $request, string $uuid): RedirectResponse
    {
        $attempt = $this->ownedAttempt($uuid);
        $data = $request->validate([
            'question_id' => ['required', 'integer', 'min:1'],
            'choice' => ['required', 'integer', 'between:0,3'],
        ]);

        $attempt = $this->scoring->answer($attempt, (int) $data['question_id'], (int) $data['choice']);

        return to_route($attempt->isCompleted() ? 'quiz.results' : 'quiz.show', $uuid, 303);
    }

    public function results(string $uuid): Response|RedirectResponse
    {
        $attempt = $this->ownedAttempt($uuid);

        if (! $attempt->isCompleted()) {
            return to_route('quiz.show', $uuid);
        }

        return response()->view('pages.results', [
            'attempt' => $attempt,
            'rank' => $this->scoring->rank($attempt->score),
            'rankProfile' => collect(config('ranks'))->firstWhere('name', $this->scoring->rank($attempt->score)),
            'funFacts' => app(WeatherFunFactService::class)->forLocation($attempt->location),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function replay(string $uuid): RedirectResponse
    {
        $attempt = $this->ownedAttempt($uuid);

        if (! $attempt->isCompleted()) {
            return to_route('quiz.show', $uuid);
        }

        return $this->startAt($attempt->location, $attempt->mode, 'quiz.results', ['uuid' => $uuid]);
    }

    private function ownedAttempt(string $uuid): QuizAttempt
    {
        $token = session()->get('poffy_player_token');
        abort_unless(is_string($token), 404);

        return $this->attempts->findOwnedAttempt($uuid, $token);
    }

    private function startAt(Location $location, string $mode, string $returnRoute, array $parameters = []): RedirectResponse
    {
        $input = ['location_id' => $location->id, 'mode' => $mode];

        try {
            $attempt = $this->attempts->start($location, $this->attempts->playerToken(), $this->draftsAllowed(), $mode);
        } catch (CurrentWeatherUnavailable $exception) {
            return to_route($returnRoute, $parameters)->withInput($input)
                ->withErrors(['location_id' => $exception->getMessage()]);
        } catch (InsufficientQuizQuestions) {
            return to_route($returnRoute, $parameters)->withInput($input)
                ->withErrors(['location_id' => 'This locality needs more historical weather data for a mixed round. Try Current Weather here or choose another locality.']);
        }

        return to_route('quiz.show', $attempt->uuid, 303);
    }

    private function draftsAllowed(): bool
    {
        return app()->environment('local') && config('poffy.allow_draft_questions') === true;
    }
}
