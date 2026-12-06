# Poffy architecture and database

Poffy is an educational Laravel 13 / Blade / Vite application for students and
residents across Cagayan's 29 cities and municipalities. It teaches interpretation
of weather estimates; it is not an emergency alert service. SQLite stores local
archive data, question templates, guest sessions, and immutable round snapshots.

```mermaid
flowchart LR
 Browser --> Routes[Session + CSRF + rate-limited routes]
 Routes --> Controller[QuizController]
 Controller --> Attempts[QuizAttemptService]
 Attempts --> Archive[QuizGenerator + DynamicQuestionService]
 Attempts --> Current[CurrentWeatherQuizService]
 Archive --> Analysis[WeatherAnalysisService]
 Current --> API[Open-Meteo current API]
 Archive --> DB[(SQLite archive and templates)]
 Attempts --> Saved[(Round snapshots + saved points)]
 Controller --> Facts[WeatherFunFactService]
```

## Tables

| Table | Purpose and relations |
| --- | --- |
| locations | Unique PSGC code, Cagayan locality name, latitude and longitude |
| weather_records | One unique location/date row; daily maximum/minimum °C, precipitation mm, maximum wind/gust km/h, weather code; nullable missing measurements |
| questions | Code, category, difficulty, active flag, historical variable/constraints, scenario, explanation and source |
| question_choices | Four choices per question, one correct flag and authored closeness rating |
| quiz_attempts | UUID, guest ownership token, locality, mode (`solo` for Mixed, `current` for Current Weather), status, score, start/completion timestamps |
| quiz_attempt_questions | Ordered immutable scenario/choices, correct/selected index, private point map and weather snapshot; nullable template reference for current questions |
| sessions, cache, jobs | Laravel session storage, cached API lists and background processing |

Foreign keys and uniqueness constraints protect locality/date and round/position
integrity. User tokens and private grading fields are excluded from serialization.
No sign-up or collection of a player's precise GPS location is required.

## Quiz algorithm

1. Validate the quiz mode and a Cagayan locality.
2. For Mixed, analyze historical frequencies and render eligible dated templates from 2021–2025.
3. Prefer unseen questions. Target two easy, three medium and two hard historical
   questions, filling from available questions when a level is exhausted.
4. Request the latest modeled weather once for the selected locality. Reject stale,
   incomplete, invalid-unit or failed responses; preserve the unfinished game on failure.
5. Append three preparedness scenarios for Mixed, or use preparedness scenarios
   for all ten Current Weather questions. Lead with the scenario most relevant
   to the model update and shuffle the remaining questions and answer positions.
6. Calculate numerical closeness by absolute error; use authored conceptual credit
   ratings otherwise. Assign distinct random points while preserving closeness order.
7. Save all ten snapshots and point maps atomically. Never reroll them on resume.
8. Accept only the owned round's current unanswered question. Reject duplicates,
   foreign questions, invalid choices and client-supplied scores.
9. Normalize earned / possible points down to a percentage. Only exact answers
   throughout can earn Aaron Clerf. Show raw points separately from answer accuracy.
10. Display explanations, source links and local archive extremes on completion.

## Philippine daily reset

Calendar days use Asia/Manila. At midnight, unfinished previous-day rounds expire;
completed results remain available. Resume and answer checks enforce this without
requiring a scheduler. `php artisan quiz:expire` also retires old rounds and is
scheduled at Philippine midnight. A future host would run `php artisan schedule:run`
every minute. Players may replay during the same day; this is not a one-play limit.

## Installation and operation

Follow README.md. `composer setup` prepares local environment, migrations and seeds.
`php artisan weather:sync` imports the archive. The SQLite file, `.env`, installed
packages and generated frontend assets are not committed. Each collaborator imports
the archive locally. Run `composer dev` for Laravel, Vite, logs and queue processing.
Production hosting is excluded by the user's December 6 instruction.
