@extends('layouts.app')

@section('content')
    @php
        $archiveAvailable = $locations->contains('has_archive', true);
        $selectedMode = $archiveAvailable ? old('mode', 'solo') : 'current';
    @endphp
    <section class="hero" aria-labelledby="hero-title">
        <div class="console-bar">
            <p class="hero-place"><x-weather-icon name="pin" /> Cagayan, Philippines</p>
            <span class="console-mode"><span aria-hidden="true"></span> Solo quiz</span>
        </div>
        <div class="hero-content">
            <p class="hero-kicker">Small paws. Big weather wisdom.</p>
            <h1 id="hero-title">Poffy<span aria-hidden="true">.</span></h1>
            <p class="hero-description">Practice safer choices for Cagayan’s weather. Answer ten questions and earn your cat rank.</p>

            @if (session('notice'))
                <p class="notice" role="status">{{ session('notice') }}</p>
            @endif

            <div class="play-panel" id="play">
                <form method="POST" action="{{ route('quiz.start') }}" class="start-form">
                    @csrf
                    <fieldset class="quiz-modes">
                        <legend>Quiz mode</legend>
                        <label class="mode-option">
                            <input type="radio" name="mode" value="solo" @checked($selectedMode !== 'current')
                                @disabled(! $archiveAvailable)>
                            <span><strong>Mixed</strong><small>7 historical + 3 current</small></span>
                        </label>
                        <label class="mode-option">
                            <input type="radio" name="mode" value="current" @checked($selectedMode === 'current')
                                @disabled($locations->isEmpty())>
                            <span><strong>Current Weather</strong><small>10 safety scenarios</small></span>
                        </label>
                    </fieldset>
                    @error('mode')
                        <p class="notice error" role="alert">{{ $message }}</p>
                    @enderror
                    <label for="location">City or municipality</label>
                    <div class="start-controls">
                        <div class="location-picker">
                            <select id="location" name="location_id" required
                                @if ($errors->has('location_id')) aria-invalid="true" aria-describedby="location-error"
                                @elseif ($locations->isEmpty()) aria-describedby="location-help"
                                @endif
                                @disabled($locations->isEmpty())>
                                <option value="">Choose your locality</option>
                                @foreach ($locations as $location)
                                    <option value="{{ $location->id }}" @selected((string) old('location_id') === (string) $location->id)>{{ $location->name }}{{ $archiveAvailable && ! $location->has_archive ? ' (current only)' : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button class="button button-primary" type="submit" @disabled($locations->isEmpty())>
                            <span class="play-symbol" aria-hidden="true"></span>
                            Start Quiz
                        </button>
                    </div>
                    @if ($locations->isEmpty())
                        <p class="hint" id="location-help">No localities have weather coordinates loaded yet.</p>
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

        <div class="mascot-screen">
            <img src="{{ asset('images/brand/poffy-pixel.webp') }}"
                alt="Poffy, a pixel-art tuxedo cat in a lavender cloud" width="512" height="512"
                fetchpriority="high">
        </div>

        <dl class="round-facts" aria-label="Weather sources and coverage">
            <div>
                <span class="fact-icon"><x-weather-icon name="calendar" /></span>
                <dt>Historical data</dt><dd>2021–2025 archive</dd>
            </div>
            <div>
                <span class="fact-icon"><x-weather-icon name="sun" /></span>
                <dt>Current data</dt><dd>Open-Meteo</dd>
            </div>
            <div>
                <span class="fact-icon"><x-weather-icon name="pin" /></span>
                <dt>Cagayan localities</dt><dd>{{ $locations->count() }} available</dd>
            </div>
        </dl>
    </section>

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
