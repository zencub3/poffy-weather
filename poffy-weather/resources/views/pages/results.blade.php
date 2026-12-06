@extends('layouts.app')

@section('title', 'Quiz results')

@section('content')
    <div class="results-shell">
        <section @class(['result-card', 'result-rare' => $attempt->score === 100]) aria-labelledby="result-title">
            <div class="earned-portrait">
                <img src="{{ asset('images/ranks/'.pathinfo($rankProfile['image'], PATHINFO_FILENAME).'.webp') }}"
                    alt="{{ $rank }} cat portrait" width="480" height="480" fetchpriority="high"
                    @class(['upside-cat' => $rank === 'Curious Kitten', 'guardian-cat' => $rank === 'Weather Guardian', 'explorer-cat' => $rank === 'Weather Explorer'])>
            </div>
            <div class="result-content">
                <p class="eyebrow">{{ $attempt->location->name }} · {{ $attempt->mode === \App\Models\QuizAttempt::MODE_CURRENT ? 'Current Weather complete' : 'Quiz complete' }}</p>
                <h1 id="result-title">{{ $rank }}</h1>
                <p class="result-feedback">{{ $attempt->score === 100 ? 'Perfect round. You got every answer exactly right.' : $rankProfile['caption'] }}</p>

                <dl class="result-stats">
                    <div><dt>Closeness score</dt><dd>{{ $attempt->score }} / 100</dd></div>
                    <div><dt>Accuracy</dt><dd>{{ (int) round($attempt->correct_answers * 100 / $attempt->total_questions) }}%</dd><p>{{ $attempt->correct_answers }} of {{ $attempt->total_questions }} exact</p></div>
                    <div><dt>Total points</dt><dd>{{ $attempt->earnedPoints() }} / {{ $attempt->possiblePoints() }}</dd></div>
                </dl>

                @error('location_id')
                    <p class="notice error" role="alert">{{ $message }}</p>
                @enderror

                <div class="result-actions">
                    <form method="POST" action="{{ route('quiz.replay', $attempt->uuid) }}">
                        @csrf
                        <button class="button button-primary" type="submit">Play Again <x-weather-icon name="arrow" /></button>
                    </form>
                    <a class="button button-secondary" href="{{ route('home') }}#location">Choose Another Municipality</a>
                </div>
            </div>
        </section>

        @if (count($funFacts))
            <section class="fun-facts" aria-labelledby="fun-facts-title">
                <div class="section-heading">
                    <h2 id="fun-facts-title">From the {{ $attempt->location->name }} archive</h2>
                    <p>Modeled extremes in the loaded 2021–2025 records. Ties show the earliest date.</p>
                </div>
                <div class="fun-fact-grid">
                    @foreach ($funFacts as $fact)
                        <article class="fact-card">
                            <h3>{{ $fact['title'] }}</h3>
                            <p class="fact-value">{{ $fact['value'] }} <span>{{ $fact['unit'] }}</span></p>
                            <p>{{ $fact['date'] }}</p>
                            <a href="{{ $fact['source'] }}" target="_blank" rel="noopener noreferrer">Open-Meteo archive <span aria-hidden="true">↗</span></a>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="review" aria-labelledby="review-title">
            <div class="section-heading">
                <h2 id="review-title">Review your answers</h2>
                @if ($attempt->questions->contains(fn ($question) => $question->weather_context['preparedness'] ?? false))
                    <p>Current estimates from <a class="underline underline-offset-2" href="https://open-meteo.com/en/docs" target="_blank" rel="noopener noreferrer">Open-Meteo</a></p>
                @endif
            </div>
            <ol class="review-list">
                @foreach ($attempt->questions as $question)
                    <li>
                        <details class="review-item" @if ($loop->first) open @endif>
                            <summary>
                                <span class="review-number" aria-label="Question {{ $question->position }}">{{ $question->position }}</span>
                                <span class="review-question">
                                    <span class="review-kind">{{ ($question->weather_context['kind'] ?? 'historical') === 'current' ? 'Latest weather' : 'Historical weather' }}</span>
                                    <span>{{ $question->scenario }}</span>
                                </span>
                                <span @class(['review-status', 'is-correct' => $question->is_correct, 'is-incorrect' => !$question->is_correct])>
                                    {{ $question->is_correct ? 'Correct' : 'Incorrect' }}
                                </span>
                            </summary>
                            <div class="review-body">
                                <dl class="review-answers">
                                    <div><dt>Your answer</dt><dd>{{ $question->choices[$question->selected_choice_index] }}</dd></div>
                                    <div><dt>Correct answer</dt><dd>{{ $question->choices[$question->correct_choice_index] }}</dd></div>
                                </dl>
                                <p>{{ $question->explanation }}</p>
                                <div class="review-foot">
                                    <strong>{{ $question->pointsForChoice($question->selected_choice_index) }} / {{ $question->maximumPoints() }} points earned</strong>
                                    @if ($question->source_url)
                                        <a href="{{ $question->source_url }}" target="_blank" rel="noopener noreferrer">{{ ($question->weather_context['preparedness'] ?? false) ? 'Official safety guidance' : 'Weather data source' }} <span aria-hidden="true">↗</span></a>
                                    @endif
                                </div>
                            </div>
                        </details>
                    </li>
                @endforeach
            </ol>
        </section>
    </div>
@endsection
