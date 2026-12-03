# Poffy Weather

Poffy is a cat-themed weather awareness and disaster preparedness quiz for the
29 cities and municipalities of Cagayan, Philippines. Solo rounds use weather
records already stored in SQLite and a snapshot of ten questions per game.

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
SQLite database, runs migrations, seeds the 29 bundled Cagayan locations, and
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

## Play the local prototype

In the existing `.env`, set `APP_ENV=local` and
`POFFY_ALLOW_DRAFT_QUESTIONS=true`. Then run these commands from the
application folder:

```sh
php artisan config:clear
npm run build
php artisan serve --host=127.0.0.1 --port=8001
```

Open <http://127.0.0.1:8001>, choose a locality, and select **Start Quiz**.
Use `composer dev` for live reloading. If an interrupted Vite watcher left a
`public/hot` marker, restart the watcher with `composer dev`, or remove the
generated marker after confirming that Vite is stopped to serve the compiled
assets.

The existing prototype database already contains the question bank. If starting
with a newly created database, run `php artisan db:seed --class=QuestionSeeder`
once to import the bundled questions. For a new checkout, complete the
first-time setup above to install dependencies and load locality records.

The draft setting defaults to false and takes effect only in Laravel’s
`local` environment. The current bank has 20 static drafts and 3 historical
templates. Localities without eligible historical records can use static
questions when at least ten are available. A replay uses unseen eligible
questions first and fills remaining slots from earlier rounds. Guest progress
is available while the same browser session is retained.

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
  data/                  Bundled Cagayan locations and draft question bank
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
| `php artisan app:setup` | Prepare the app key, database, and location seed data only |
| `composer dev` | Run the development processes |
| `composer test` | Run tests using the isolated in-memory SQLite test database |
| `npm run build` | Build frontend assets |
| `composer check` | Run tests and build frontend assets |
| `php artisan migrate` | Apply new migrations to the local database |
| `php artisan route:list` | List implemented routes |
| `php artisan locations:map` | Interactively review coordinates for locations missing them |

Coordinate mapping calls the configured geocoding service and asks before saving
a candidate. Weather services/controllers that are still empty are scaffolding,
not working weather endpoints.

See [CONTRIBUTING.md](CONTRIBUTING.md) for working together through GitHub branches
and pull requests.

## Development checklist

- [x] Build the responsive homepage and connect it to saved locality records.
- [x] Generate and resume ten-question rounds with saved question and choice order.
- [x] Validate and score answers server-side, then show ranks and educational review.
- [x] Preserve completed attempts and prioritize unseen questions on replay.
- [x] Cover gameplay, ownership, validation, scoring, and draft access in feature tests.
- [ ] Review and approve the question bank before public play.
- [ ] Complete the historical dataset for the 2021–2025 window.
- [ ] Implement Party Mode in a future iteration.
