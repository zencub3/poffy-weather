@extends('layouts.app')

@section('title', 'Weather quiz')

@section('content')
    <div class="game-shell">
        <a class="back-link" href="{{ route('home') }}">← Return to Homepage</a>

        <section class="card game-card" aria-labelledby="quiz-title">
            <div class="game-meta">
                <h1 id="quiz-title">{{ $municipality }}</h1>
                <span class="counter">Question {{ $position }} of {{ $total }}</span>
            </div>
            <progress class="progress" value="{{ $answered }}" max="{{ $total }}" aria-label="{{ $answered }} of {{ $total }} questions answered"></progress>

            <form method="POST" action="{{ route('quiz.answer', $uuid) }}">
                @csrf
                <input type="hidden" name="question_id" value="{{ $question['id'] }}">
                <div class="tags">
                    <span class="badge badge-neutral">{{ $section === 'current' ? 'Latest weather · Part 2' : 'Historical weather · Part 1' }}</span>
                    <span class="badge">{{ str($question['category'])->headline() }}</span>
                    <span class="badge badge-neutral">{{ ucfirst($question['difficulty']) }}</span>
                </div>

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
                            <input type="radio" name="choice" value="{{ $index }}" required>
                            <span>{{ $choice }}</span>
                        </label>
                    @endforeach
                </fieldset>

                <div class="game-actions">
                    <button class="button button-primary" type="submit">
                        {{ $position === $total ? 'Finish Quiz' : 'Next Question' }} <span aria-hidden="true">→</span>
                    </button>
                </div>
            </form>
        </section>
        <p class="game-note">Your progress is saved for this browser session.</p>
    </div>
@endsection
