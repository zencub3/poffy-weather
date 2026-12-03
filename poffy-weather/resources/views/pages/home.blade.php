@extends('layouts.app')

@section('content')
    <div class="hero">
        <section class="hero-copy" aria-labelledby="hero-title">
            <p class="eyebrow">Cagayan, Philippines</p>
            <h1 id="hero-title">Small paws. <span>Big weather wisdom.</span></h1>
            <p>Join Poffy for a weather preparedness quiz. Practice what to do in extreme heat, heavy rain, and strong winds with scenarios inspired by your locality.</p>
        </section>

        <section class="card play-card" aria-labelledby="play-title">
            <div class="play-heading">
                <span class="icon-tile" aria-hidden="true">🐱</span>
                <h2 id="play-title">Play solo</h2>
            </div>

            @if (session('notice'))
                <p class="notice" role="status">{{ session('notice') }}</p>
            @endif

            @if ($currentAttempt)
                <a class="button button-secondary" href="{{ route('quiz.show', $currentAttempt->uuid) }}">Continue Previous Quiz</a>
            @endif

            <form method="POST" action="{{ route('quiz.start') }}" class="start-form">
                @csrf
                <label for="location">City or municipality</label>
                <select id="location" name="location_id" required aria-describedby="location-help{{ $errors->has('location_id') ? ' location-error' : '' }}" @disabled($locations->isEmpty())>
                    <option value="">Choose your locality</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected((string) old('location_id') === (string) $location->id)>{{ $location->name }}</option>
                    @endforeach
                </select>
                <p class="hint" id="location-help">
                    @if ($locations->isEmpty())
                        Localities are currently unavailable.
                    @else
                        Where historical data is unavailable, Poffy uses static practice questions.
                    @endif
                </p>
                @error('location_id')
                    <p class="notice error" id="location-error" role="alert">{{ $message }}</p>
                @enderror
                @if ($currentAttempt)
                    <p class="hint">Starting a new quiz replaces your unfinished round.</p>
                @endif
                <button class="button button-primary" type="submit" @disabled($locations->isEmpty())>Start Quiz <span aria-hidden="true">→</span></button>
            </form>

            <button class="button button-party" type="button" disabled>
                <span>Party Mode</span><span class="badge">Coming Soon</span>
            </button>

            @if ($draftsAllowed)
                <p class="hint">Local demo includes draft questions pending review.</p>
            @endif
        </section>
    </div>

    <dl class="card facts" aria-label="Quiz at a glance">
        <div><dt>Cagayan localities</dt><dd>{{ $locations->count() }}</dd></div>
        <div><dt>Historical weather window</dt><dd>2021–2025</dd></div>
        <div><dt>Questions per game</dt><dd>10</dd></div>
    </dl>
    <p class="coverage-note">
        @if ($coverage->first_date)
            Loaded weather records span
            {{ Illuminate\Support\Carbon::parse($coverage->first_date)->format('M j, Y') }} to
            {{ Illuminate\Support\Carbon::parse($coverage->last_date)->format('M j, Y') }}.
        @else
            No historical weather records are currently loaded for this window.
        @endif
    </p>

    <section class="topics" aria-labelledby="topics-title">
        <h2 id="topics-title">What you’ll practice</h2>
        <div class="topic-grid">
            <article class="card topic"><span class="icon-tile heat" aria-hidden="true">☀️</span><h3>Heat</h3><p>Recognize heat stress and prepare for hot, humid days.</p></article>
            <article class="card topic"><span class="icon-tile rain" aria-hidden="true">🌧️</span><h3>Rainfall</h3><p>Assess heavy rain scenarios and make safer choices around floodwater.</p></article>
            <article class="card topic"><span class="icon-tile wind" aria-hidden="true">💨</span><h3>Strong wind</h3><p>Find safer shelter and use official warnings to guide decisions.</p></article>
            <article class="card topic"><span class="icon-tile" aria-hidden="true">🎒</span><h3>General preparedness</h3><p>Build a family emergency plan and find reliable advisories.</p></article>
        </div>
    </section>
@endsection
