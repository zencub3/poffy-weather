@extends('layouts.app')

@section('title', 'Weather quiz')

@section('content')
    <div class="game-shell">
        <a class="back-link" href="{{ route('home') }}"><span aria-hidden="true">←</span> Back to home</a>

        <section class="game-card" aria-labelledby="quiz-title">
            <header class="game-header">
                <div>
                    <p class="eyebrow game-place"><x-weather-icon name="pin" /> {{ $municipality }}</p>
                    <h1 id="quiz-title">{{ $currentOnly ? 'Current Weather' : ($section === 'current' ? 'Latest weather' : 'Historical weather') }}</h1>
                </div>
                <p class="counter">Question {{ $position }} of {{ $total }}</p>
                <progress class="progress" value="{{ $answered }}" max="{{ $total }}" aria-label="{{ $answered }} of {{ $total }} questions answered"></progress>
            </header>

            <form method="POST" action="{{ route('quiz.answer', $uuid) }}" class="question-form">
                @csrf
                <input type="hidden" name="question_id" value="{{ $question['id'] }}">

                <p class="question-meta">
                    <x-weather-icon :name="match ($question['category']) { 'heat' => 'sun', 'rainfall' => 'rain', 'strong_wind' => 'wind', default => 'book' }" />
                    {{ str($question['category'])->headline() }} <span aria-hidden="true">·</span> {{ ucfirst($question['difficulty']) }}
                </p>

                @if ($errors->any())
                    <div class="notice error" role="alert">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <fieldset class="choices">
                    <legend>{{ $question['scenario'] }}</legend>
                    @foreach ($question['choices'] as $index => $choice)
                        <label class="choice">
                            <input type="radio" name="choice" value="{{ $index }}" required
                                @checked(old('choice') !== null && (string) old('choice') === (string) $index)>
                            <span class="choice-letter" aria-hidden="true">{{ chr(65 + $index) }}</span>
                            <span class="choice-text">{{ $choice }}</span>
                            <span class="choice-indicator" aria-hidden="true"><x-weather-icon name="check" /></span>
                        </label>
                    @endforeach
                </fieldset>

                <div class="game-actions">
                    <p>Your progress is saved in this browser session.</p>
                    <button class="button button-primary" type="submit">
                        {{ $position === $total ? 'Finish Quiz' : 'Next Question' }} <x-weather-icon name="arrow" />
                    </button>
                </div>
            </form>
        </section>
    </div>
@endsection
