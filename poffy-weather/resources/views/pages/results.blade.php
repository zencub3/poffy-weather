@extends('layouts.app')

@section('title', 'Quiz results')

@section('content')
    <div class="game-shell">
        <section class="card result-card" aria-labelledby="result-title">
            <div class="earned-portrait"><img src="{{ asset('images/ranks/'.$rankProfile['image']) }}" alt="Your {{ $rank }} cat" width="400" height="400" @class(['upside-cat' => $rank === 'Curious Kitten'])></div>
            <p class="eyebrow">{{ $rankProfile['caption'] }}</p>
            <p class="eyebrow">{{ $attempt->location->name }} · Quiz complete</p>
            <h1 id="result-title">{{ $rank }}</h1>
            <p class="result-feedback">
                @if ($attempt->score === 100)
                    A perfect round! Keep putting your weather wisdom into practice.
                @else
                    Every round builds your preparedness. Review your answers to see what you can take into the next one.
                @endif
            </p>

            <dl class="result-stats">
                <div><dt>Accuracy</dt><dd>{{ (int) round($attempt->correct_answers * 100 / $attempt->total_questions) }}%</dd></div>
                <div><dt>Closeness score</dt><dd>{{ $attempt->score }} / 100</dd></div>
                <div><dt>Total points</dt><dd>{{ $attempt->earnedPoints() }} / {{ $attempt->possiblePoints() }}</dd></div>
                <div><dt>Correct</dt><dd>{{ $attempt->correct_answers }}</dd></div>
                <div><dt>Incorrect</dt><dd>{{ $attempt->total_questions - $attempt->correct_answers }}</dd></div>
            </dl>

            @error('location_id')
                <p class="notice error" role="alert">{{ $message }}</p>
            @enderror
            <div class="result-actions">
                <form method="POST" action="{{ route('quiz.replay', $attempt->uuid) }}">
                    @csrf
                    <button class="button button-primary" type="submit">Play Again</button>
                </form>
                <a class="button button-secondary" href="{{ route('home') }}#location">Choose Another Municipality</a>
            </div>
        </section>

        @if (count($funFacts))
        <section class="fun-facts" aria-labelledby="fun-facts-title"><p class="eyebrow">Your locality, in the archive</p><h2 id="fun-facts-title">A few things the skies remember.</h2>
            <div class="fun-fact-grid">@foreach ($funFacts as $fact)
            <article class="card fact-card"><p>{{ $fact['title'] }}</p><h3>{{ $fact['value'] }} <span>{{ $fact['unit'] }}</span></h3><p>{{ $fact['location'] }} · {{ $fact['date'] }}</p><a href="{{ $fact['source'] }}" target="_blank" rel="noopener noreferrer">Open-Meteo archive ↗</a></article>
            @endforeach</div><p class="hint">Extremes within the loaded 2021–2025 records; ties show the earliest date. Modeled estimates do not confirm disaster impacts.</p>
        </section>
        @endif
        <section class="review" aria-labelledby="review-title">
            <h2 id="review-title">Review your answers</h2>
            <ol class="review-list">
                @foreach ($attempt->questions as $question)
                    <li class="card review-item">
                        <div class="tags">
                            <span class="badge badge-neutral">Question {{ $question->position }}</span>
                            <span class="badge badge-neutral">{{ ($question->weather_context['kind'] ?? 'historical') === 'current' ? 'Latest weather' : 'Historical weather' }}</span>
                            <span @class(['badge', 'is-correct' => $question->is_correct, 'is-incorrect' => !$question->is_correct])>{{ $question->is_correct ? 'Correct' : 'Incorrect' }}</span>
                        </div>
                        <h3>{{ $question->scenario }}</h3>
                        <dl class="review-answers">
                            <div><dt>Your answer</dt><dd>{{ $question->choices[$question->selected_choice_index] }}</dd></div>
                            <div><dt>Correct answer</dt><dd>{{ $question->choices[$question->correct_choice_index] }}</dd></div>
                        </dl>
                        <p>{{ $question->explanation }}</p>
                        <p>{{ $question->pointsForChoice($question->selected_choice_index) }} / {{ $question->maximumPoints() }} points earned</p>
                        @if ($question->source_url)
                            <a href="{{ $question->source_url }}" target="_blank" rel="noopener noreferrer">Weather data source</a>
                        @endif
                    </li>
                @endforeach
            </ol>
        </section>
    </div>
@endsection
