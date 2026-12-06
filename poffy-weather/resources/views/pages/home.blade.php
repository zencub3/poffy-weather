@extends('layouts.app')

@section('content')
    <section class="hero" aria-labelledby="hero-title">
        <div class="hero-content">
            <p class="eyebrow hero-place"><x-weather-icon name="pin" /> Cagayan, Philippines</p>
            <h1 id="hero-title">Small paws.<br><em>Big weather</em><br> wisdom.</h1>
            <p class="hero-description">Play ten questions about your locality’s weather, then see which cat rank you earn.</p>

            @if (session('notice'))
                <p class="notice" role="status">{{ session('notice') }}</p>
            @endif

            <div class="play-panel" id="play">
                <form method="POST" action="{{ route('quiz.start') }}" class="start-form">
                    @csrf
                    <label for="location">City or municipality</label>
                    <div class="start-controls">
                        <select id="location" name="location_id" required
                            @if ($errors->has('location_id')) aria-invalid="true" aria-describedby="location-error"
                            @elseif ($locations->isEmpty()) aria-describedby="location-help"
                            @endif
                            @disabled($locations->isEmpty())>
                            <option value="">Choose your locality</option>
                            @foreach ($locations as $location)
                                <option value="{{ $location->id }}" @selected((string) old('location_id') === (string) $location->id)>{{ $location->name }}</option>
                            @endforeach
                        </select>
                        <button class="button button-primary" type="submit" @disabled($locations->isEmpty())>
                            Start Quiz <x-weather-icon name="arrow" />
                        </button>
                    </div>
                    @if ($locations->isEmpty())
                        <p class="hint" id="location-help">No localities have historical weather data loaded yet.</p>
                    @endif
                    @error('location_id')
                        <p class="notice error" id="location-error" role="alert">{{ $message }}</p>
                    @enderror
                </form>

                @if ($currentAttempt)
                    <a class="continue-link" href="{{ route('quiz.show', $currentAttempt->uuid) }}">
                        Continue Previous Quiz <x-weather-icon name="arrow" />
                    </a>
                    <p class="hint">Starting a new quiz replaces your unfinished round.</p>
                @endif

                @if ($draftsAllowed)
                    <p class="hint">Local demo includes draft questions pending review.</p>
                @endif
            </div>
        </div>

        <figure class="hero-portrait">
            <img src="{{ asset('images/ranks/weather-guardian.webp') }}"
                alt="Black-and-white cat with a green toy on its back" width="960" height="1280" fetchpriority="high">
            <figcaption>
                <span class="portrait-icon"><x-weather-icon name="paw" /></span>
                <span><strong>Weather Guardian</strong><span>Closeness score of 80 or higher</span></span>
            </figcaption>
        </figure>
    </section>

    <dl class="round-facts" aria-label="Quiz at a glance">
        <div>
            <span class="fact-icon"><x-weather-icon name="calendar" /></span>
            <dt>From the archive</dt><dd>7 questions</dd>
        </div>
        <div>
            <span class="fact-icon"><x-weather-icon name="sun" /></span>
            <dt>From the latest update</dt><dd>3 questions</dd>
        </div>
        <div>
            <span class="fact-icon"><x-weather-icon name="pin" /></span>
            <dt>Choose your locality</dt><dd>{{ $locations->count() }} in Cagayan</dd>
        </div>
    </dl>

    <x-rank-gallery />

    <section class="topics" aria-labelledby="topics-title">
        <div class="section-heading">
            <h2 id="topics-title">What you’ll learn</h2>
            <p>Closer answers earn more partial credit. Review the explanation for each answer after you finish.</p>
        </div>
        <div class="topic-grid">
            <article class="topic"><span class="icon-tile heat"><x-weather-icon name="sun" /></span><h3>Temperature</h3><p>Read daily highs, lows, and temperature ranges.</p></article>
            <article class="topic"><span class="icon-tile rain"><x-weather-icon name="rain" /></span><h3>Rainfall</h3><p>Tell daily rainfall totals apart from hourly intensity.</p></article>
            <article class="topic"><span class="icon-tile wind"><x-weather-icon name="wind" /></span><h3>Wind</h3><p>Compare wind speeds and gusts in the archive.</p></article>
            <article class="topic"><span class="icon-tile evidence"><x-weather-icon name="book" /></span><h3>Weather records</h3><p>Learn what past estimates can tell you about a weather event.</p></article>
        </div>
        <p class="coverage-note">
            @if ($coverage->first_date)
                Loaded archive: {{ Illuminate\Support\Carbon::parse($coverage->first_date)->format('M j, Y') }} to
                {{ Illuminate\Support\Carbon::parse($coverage->last_date)->format('M j, Y') }}.
            @else
                The archive has no records loaded yet.
            @endif
            <a href="https://open-meteo.com/en/docs/historical-weather-api" target="_blank" rel="noopener noreferrer">Open-Meteo data</a>
        </p>
    </section>
@endsection
