# Poffy Weather

Poffy is a cat-themed weather awareness and disaster preparedness quiz for the
29 cities and municipalities of Cagayan, Philippines. Solo rounds use weather
records already stored in SQLite plus a fresh current-weather request when each game starts. Ten question snapshots preserve that round’s data, choices, and point values.

## Requirements

- PHP 8.4.1 or newer for the locked development/test dependencies (this setup was verified on PHP 8.5).
- Composer 2 and the PHP extensions required by `composer check-platform-reqs`, including PDO SQLite.
- Node.js 22.13 or newer and npm 10 or newer. `.nvmrc` selects Node 26, which was used to verify this setup.
- Git.

SQLite is the default database. Local setup does not require MySQL, Redis, or a mail server.

## First-time setup

Run these commands inside this application folder, which contains `artisan` and `composer.json`:

```sh
composer setup
composer dev
```

`composer setup` installs locked PHP and JavaScript dependencies, copies
`.env.example` if `.env` is missing, generates a missing app key, creates a missing
SQLite database, runs migrations, seeds the 29 bundled Cagayan locations and 16 historical question templates, and
builds frontend assets. Repeating it preserves the existing app key and database;
location seed records are updated by PSGC code without creating duplicates.
Seeding uses the bundled JSON file and does not call external APIs.

`composer dev` starts Laravel, Vite with live reloading, the queue worker, and the
log viewer where supported. Open **http://127.0.0.1:8001**. Stop the processes with
Ctrl+C. Run only one copy of the development server at a time.

To serve already-built assets without the Vite watcher:

```sh
php artisan serve
```

## Load historical weather and play

After first-time setup, download the 2021–2025 daily archive:

```sh
php artisan weather:sync --start=2021-01-01 --end=2025-12-31
composer dev
```

The synchronization command fetches Open-Meteo historical weather for all 29
localities, validates complete daily date sequences, and stores the records in
your local SQLite database. Re-running skips complete localities. Use
`--location=0201504000` to load one PSGC locality or `--force` to refresh it.
The database is ignored by Git; each collaborator runs the import locally.

Open the configured `APP_URL`, choose a locality, and start a new quiz. This
fresh clone uses http://127.0.0.1:8002 with Vite on port 5174 in its local `.env`.
**Mixed** has seven historical questions followed by three current-weather
questions. It needs enough usable archive records to render ten different
historical templates. **Current Weather** uses one fresh Open-Meteo update for
all ten questions and works for any listed locality with mapped coordinates.

Seven questions are selected from 16 active historical templates covering temperature, rainfall,
wind, and interpretation of historical evidence. Questions include actual dates
and model-estimated values. Numeric choices are calculated from the same record
as the question. Results link to the data source. These estimates are not
confirmed disaster reports or current forecasts.

Source and variable definitions:
[Open-Meteo Historical Weather API](https://open-meteo.com/en/docs/historical-weather-api).
The request uses Celsius, millimeters, km/h, and local days in Asia/Manila.

Replay prioritizes unseen templates before reusing older ones. Old static question
rows are retired, preserving references in saved rounds; start a new round to
use the historical and latest-weather sections. Optional local draft access applies to historical
templates too and never enables a static fallback.

## Environment variables

Each collaborator has their own ignored `.env`. `.env.example` contains shared
defaults without credentials. Keep `APP_KEY` unchanged once generated.

| Variable | Purpose / default |
| --- | --- |
| `APP_NAME` | `Poffy Weather`, also used as the page title |
| `APP_ENV`, `APP_DEBUG` | `local`, `true` for development |
| `POFFY_ALLOW_DRAFT_QUESTIONS` | `false`; set to `true` for local demonstrations |
| `APP_URL` | `http://127.0.0.1:8001` |
| `SERVER_HOST`, `SERVER_PORT` | Laravel listener: `127.0.0.1`, `8001` |
| `VITE_HOST`, `VITE_PORT` | Vite listener: `127.0.0.1`, `5173` |
| `DB_CONNECTION` | `sqlite`; leave `DB_DATABASE` unset for `database/database.sqlite` |
| `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` | `database`; migrations create the required tables |
| `MAIL_MAILER` | `log`; local email is written to the application log |
| `PSGC_BASE_URL`, `PSGC_PROVINCE_CODE` | PSGC endpoint and Cagayan province code |
| `PSGC_TIMEOUT` | Location request timeout in seconds: `15` |
| `OPEN_METEO_GEOCODING_URL`, `OPEN_METEO_HISTORICAL_URL` | Geocoding and historical weather endpoints |
| `OPEN_METEO_CURRENT_URL` | Current-weather endpoint; defaults to `https://api.open-meteo.com/v1/forecast` |
| `OPEN_METEO_TIMEOUT` | Open-Meteo request timeout in seconds: `15` |

If port 8001 is busy, change both `SERVER_PORT` and the port in `APP_URL`. Vite
uses a separate port and reports a conflict instead of silently choosing another.
After editing `.env`, run `php artisan config:clear` and restart `composer dev`.
Only public values belong in `VITE_` variables because Vite can expose them to the browser.

## Project structure

```text
app/
  Console/Commands/       Local setup and coordinate-mapping commands
  Http/Controllers/Api/  JSON controller stubs for locations and weather
  Models/                Database models
  Services/              PSGC, geocoding, location, and weather services
bootstrap/app.php        Web/API route and middleware registration
config/                  Laravel settings; API environment mappings in services.php
database/
  data/                  Bundled Cagayan locations and historical question templates
  migrations/            Database schema changes
  seeders/               DatabaseSeeder delegates to LocationSeeder
resources/
  views/layouts/         Shared HTML page shell
  views/pages/           Homepage, quiz, and results
  css/app.css            Tailwind stylesheet entry point
  js/app.js              JavaScript entry point
routes/
  web.php                Browser pages with sessions and CSRF protection
  api.php                Future JSON endpoints, automatically prefixed /api
  console.php            Console route definitions
public/                  Web entry point and generated build output
tests/Feature/           HTTP, setup, and database integration tests
tests/Unit/              Isolated unit tests
```

Edit frontend source in `resources/`; Vite writes generated files into
`public/build/`. Put HTTP handling in controllers, business logic and external
API calls in services, and persistent data access in models. Blade and API
requests use the same Laravel app; no separate frontend server project is needed.

## Daily commands

| Command | Action |
| --- | --- |
| `composer setup` | Install and prepare the local application |
| `php artisan app:setup` | Prepare the app key, database, locality and question seed data |
| `composer dev` | Run the development processes |
| `composer test` | Run tests using the isolated in-memory SQLite test database |
| `npm run build` | Build frontend assets |
| `composer check` | Run tests and build frontend assets |
| `php artisan migrate` | Apply new migrations to the local database |
| `php artisan route:list` | List implemented routes |
| `php artisan weather:sync` | Load the 2021–2025 historical archive |
| `php artisan locations:map` | Interactively review coordinates for locations missing them |

Coordinate mapping calls the configured geocoding service and asks before saving
a candidate. Historical synchronization uses the configured Open-Meteo archive endpoint.

See [CONTRIBUTING.md](CONTRIBUTING.md) for working together through GitHub branches
and pull requests.

## Development checklist

- [x] Build the responsive homepage and connect it to saved locality records.
- [x] Generate and resume ten-question rounds with saved question and choice order.
- [x] Validate and score answers server-side, then show ranks and educational review.
- [x] Preserve completed attempts and prioritize unseen questions on replay.
- [x] Cover gameplay, ownership, validation, scoring, and draft access in feature tests.
- [ ] Review and approve the question bank before public play.
- [x] Import the 2021–2025 archive locally: 52,954 daily records across 29 localities.
- [ ] Implement Party Mode in a future iteration.


## Latest-weather section and points

Starting or replaying a round requests the latest modeled weather for the selected
locality from [Open-Meteo](https://open-meteo.com/en/docs). Mixed uses that
timestamped update for three practical safety questions. Current Weather uses
the same update for ten short scenarios about heat, rain, wind, lightning,
flooded routes, and family preparedness. The first scenario reflects the modeled
conditions. Other scenarios can ask what to do if conditions change. Results
explain the safest action and link to official guidance. A replay keeps the same
mode and location and requests a new update. Open-Meteo can return the same values
within its refresh interval.

Current data must have the expected units and a recent Asia/Manila timestamp.
An unavailable, incomplete, or stale response gives a retry message and preserves
the unfinished round. Refreshing or resuming a saved round does not fetch new data
or reroll its points. Older saved rounds keep their original scoring.

New answer choices receive distinct saved point values from these bands:

| Answer closeness | Random point range |
| --- | --- |
| Exact | 85–99 |
| Close (rating 60–99) | 60–79 |
| Partial (rating 30–59) | 35–54 |
| Farther away (rating 0–29) | 11–29 |

Numerical closeness uses absolute distance from the correct rounded value relative
to the most distant offered answer. Historical conceptual answers and current
preparedness choices use authored ratings. Preparedness choices award the most
points to the most protective action and partial credit for less complete choices.
Equally close alternatives can earn different values within their shared band.
None of the new answered-choice awards are 0 or 10.

Results distinguish exact-answer accuracy from raw earned points and a normalized
closeness score. The normalized score is the earned total divided by that round’s
possible total, rounded down to a percentage. Aaron Clerf requires 100, which
requires every answer to be exact. The server saves points before answers are
submitted and does not accept point values supplied by the browser.

## Development checklist and review materials

The [86-item development audit](docs/CHECKLIST.md) replaces the old 15/86 count.
See [architecture and database](docs/ARCHITECTURE.md),
[API and official-guidance review](docs/API-AND-GUIDANCE.md),
[wireframes](docs/wireframes.svg), [demo and UAT plan](docs/DEMO-AND-UAT.md),
[presentation PDF](output/pdf/poffy-presentation.pdf) and [speaker notes](docs/PRESENTATION.md), and [local verification](docs/verification.json).

The five rank portraits are the user's supplied photos, copied unchanged and
framed in CSS; Curious Kitten is displayed upright with CSS rotation. Aaron Clerf
uses the intense-looking tabby screenshot. All exact answers are required for it.
Historical fun facts show the earliest date when multiple archive days tie.

Unfinished rounds expire at midnight in Asia/Manila. The scheduled cleanup command
is `php artisan quiz:expire`; request-time checks also enforce expiry. Completed
results remain available. No hosting/deployment has been performed, as requested.

Browser/real-device visual review and participant UAT remain pending. The eight-page presentation PDF has been rendered and inspected. The GitHub workflow runs tests and a frontend build on pushes and
pull requests; its result should be checked independently of local verification.
