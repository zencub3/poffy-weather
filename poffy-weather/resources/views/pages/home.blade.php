@extends('layouts.app')

@section('content')
    <div class="home-intro"><p class="eyebrow">A little curiosity. A wiser tomorrow.</p><p class="edition">CAGAYAN WEATHER CLUB / DAILY EDITION</p></div>
    <div class="hero">
        <section class="hero-copy" aria-labelledby="hero-title">
            <p class="eyebrow">Cagayan, Philippines</p>
            <h1 id="hero-title">Small paws. <span>Big weather wisdom.</span></h1>
            <p>Explore your locality’s weather: seven historical questions followed by three using the latest local update, fetched when you start a round.</p>
        <figure class="hero-portrait"><img src="{{ asset('images/ranks/weather-guardian.jpeg') }}" alt="Poffy’s black-and-white Weather Guardian cat wearing a green toy" width="1536" height="2048" fetchpriority="high"><figcaption>Stay curious. Stay weather-wise.</figcaption></figure>
        </section>

        <section class="card play-card" aria-labelledby="play-title">
            <div class="play-heading">
                <span class="icon-tile" aria-hidden="true"><x-weather-icon name="paw" /></span>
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
                        No localities have historical weather data loaded yet.
                    @else
                        Only localities with historical weather records are listed. Static practice questions are no longer used.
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
        <div><dt>Round sections</dt><dd>7 historical + 3 latest</dd></div>
        <div><dt>Cagayan localities</dt><dd>{{ $locations->count() }}</dd></div>
        <div><dt>Historical weather window</dt><dd>2021–2025</dd></div>
        <div><dt>Questions per game</dt><dd>10</dd></div>
    </dl>
    <p class="coverage-note">Closer answers earn more partial credit. Randomized points are saved for the round; exact answers always earn the most. Latest weather values are model estimates with a timestamp.</p>
    <p class="coverage-note">
        Data: <a href="https://open-meteo.com/en/docs/historical-weather-api" target="_blank" rel="noopener noreferrer">Open-Meteo historical reanalysis</a>. Values are modeled estimates, not confirmed local disaster reports.
        @if ($coverage->first_date)
            Loaded weather records span
            {{ Illuminate\Support\Carbon::parse($coverage->first_date)->format('M j, Y') }} to
            {{ Illuminate\Support\Carbon::parse($coverage->last_date)->format('M j, Y') }}.
        @else
            No historical weather records are currently loaded for this window.
        @endif
    </p>

    <section class="topics" aria-labelledby="topics-title">
        <h2 id="topics-title">What you’ll investigate</h2>
        <div class="topic-grid">
            <article class="card topic"><span class="icon-tile heat" aria-hidden="true"><x-weather-icon name="sun" /></span><h3>Temperature</h3><p>Interpret daily maxima, minima, and temperature ranges.</p></article>
            <article class="card topic"><span class="icon-tile rain" aria-hidden="true"><x-weather-icon name="rain" /></span><h3>Rainfall</h3><p>Distinguish accumulated rainfall from hourly intensity and flood impacts.</p></article>
            <article class="card topic"><span class="icon-tile wind" aria-hidden="true"><x-weather-icon name="wind" /></span><h3>Wind</h3><p>Compare daily wind and gust records and their limits.</p></article>
            <article class="card topic"><span class="icon-tile" aria-hidden="true"><x-weather-icon name="paw" /></span><h3>Data interpretation</h3><p>Evaluate sources, comparisons, forecasts, and historical evidence.</p></article>
        </div>
    </section>
<x-rank-gallery />
@endsection
