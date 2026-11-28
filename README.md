# marquee-api

A REST API that drives the 256 × 64 LED matrix display (four 64×64 HUB75 panels on an
Adafruit Matrix Portal S3; firmware lives in `~/Projects/MatrixTest`).

The API decides **what** the display shows, **for how long**, and **with what data**. The
display is a thin client: it fetches a playlist, shows each slide in turn, and repeats.

**Status:** the web UI manages everything: screens and their devices, playlists, slides and news sources. Next is the API the displays call (`/api/v1/screen/playlist` and the slide data behind it).

```
   Open-Meteo        RSS feeds        (later: calendar, to-dos, monitoring...)
        \               |               /
         v              v              v
   +-----------------------------------------+
   | marquee-api                             |
   |   collectors  -> cache                  |  scheduled fetches, cleanup, rounding
   |   slides + playlists (server config)    |  what to show, in what order, how long
   |   REST  /api/v1/screen/...   (JSON:API) |
   +-----------------------------------------+
                        | JSON over Wi-Fi
                        v
   +-----------------------------------------+
   | Matrix Portal S3 + 4 panels (firmware)  |
   |   one renderer per template             |  draws; no data logic
   +-----------------------------------------+
```

## Stack

| Layer | Choice |
|---|---|
| Back end | Laravel 13, PHP 8.5 (required), MySQL 8.4 locally (Sail), Postgres 18 in production (the tests pass on both) |
| API | `/api/v1`, [JSON:API](https://jsonapi.org) via Laravel's `JsonApiResource`, Sanctum bearer tokens (one per device) |
| Web UI auth | Fortify: email + password, password reset. Registration is off. |
| Web UI | Inertia 3 + Vue 3 (Options API, TypeScript strict), FormKit (open-source) for forms, native `<dialog>` for modals. Atomic Design components with BEM scoped styles. Mobile-first CSS in cascade layers with oklch design tokens (`resources/css/tokens.css`): the logo's navy and LED colors, and a dark theme that follows the system setting. No Tailwind. |
| API docs | Spec-first [OpenAPI 3.1](openapi/openapi.yaml), enforced in tests by [Spectator](https://github.com/hotmeteor/spectator), published at `/docs` with [Scalar](https://scalar.com) (telemetry and promotions off), plus a Postman collection built from the spec |
| Calendars | `sabre/vobject` for ICS files (repeating events, time zones), fetched through the same SSRF-safe client |
| Feeds | `php-feed-io/feed-io` behind an SSRF-safe fetcher (`App\Support\Http\SafeHttpClient`) using PHP 8.5's WHATWG URL parser |
| Tests / style | PHPUnit (against MySQL in Sail; no network: fake DNS and `Http::preventStrayRequests()`), Pint (Laravel preset + `declare(strict_types=1)`), `vue-tsc` |

## Development

Runs locally with [Laravel Sail](https://laravel.com/docs/sail) (Docker): PHP 8.5, MySQL 8.4 and Mailpit.
Vite runs on your Mac, not in the container.

```sh
composer install && npm install
cp .env.example .env
./vendor/bin/sail up -d              # start PHP, MySQL and Mailpit
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed   # test@example.com / password, with a demo screen, device and playlist
npm run dev                          # Vite with hot reload
```

| URL | What |
|---|---|
| http://localhost:8080 | The app (web UI and `/api`) |
| http://localhost:8026 | Mailpit: catches outgoing email, such as password resets |
| http://localhost:8080/docs | Public API reference, the OpenAPI spec, and the Postman collection |

The `scheduler` container runs Laravel's scheduler (`news:collect` every ten minutes,
`weather:alerts`, `calendars:sync` and `sites:check` every five, and `model:prune` daily
for old interruptions and anything deleted more than 30 days ago), and
the `queue` container runs the jobs it queues. In production, use the usual cron entry
(`* * * * * php artisan schedule:run`) and keep `php artisan queue:work` running under a
process manager such as Supervisor.
| `localhost:3307` | MySQL, for a database client (user `sail`, password `password`, database `marquee`) |

The ports differ from Sail's defaults so this project can run alongside other Sail
projects. They're set in `.env` (`APP_PORT`, `FORWARD_DB_PORT`, …).

Run `artisan` through Sail, because the database host `mysql` only exists inside Docker.
A shell alias helps: `alias sail='sh $([ -f sail ] && echo sail || echo vendor/bin/sail)'`.

| Command | What it does |
|---|---|
| `sail artisan user:create` | Create a web UI account (prompts for the password) |
| *(also in the web UI)* `sail artisan screen:create "Office" --user=you@example.com --device="Office wall"` | Create a screen and its first device, and print the device's API token (shown once). 256 × 64 by default; also `--width`, `--height`, `--timezone`. Leave out `--device` to create only the screen. |
| `sail artisan device:create scr_h67ekc "Kitchen"` | Add another physical display to a screen (by its public ID) and print its token |
| `sail artisan screen:list` / `sail artisan device:list [scr_…]` | List screens or devices with their public IDs (`--user=you@example.com` to show one account's) |
| `sail artisan device:rotate-token dev_iody0g` | Replace a device's token, revoking the old one |
| `sail artisan test` | Run the test suite (uses a separate `testing` MySQL database, so run it through Sail) |
| `sail down` | Stop the containers (data stays in the `sail-mysql` volume) |
| `./vendor/bin/pint` | Format PHP |
| `npm run typecheck` / `npm run build` | Type-check / build the front end (the build also generates the Postman collection) |
| `npm run docs:postman` | Regenerate the Postman collection from `openapi/openapi.yaml` |
| `sail artisan logo:find` | Look again for logos found automatically (weekly on the scheduler; user-chosen logos are left alone) |
| `sail artisan logo:convert` | Re-convert logos after changing `MARQUEE_LOGO_WIDTH`/`MARQUEE_LOGO_HEIGHT` |
| `sail artisan weather:alerts` | Check the National Weather Service for every weather alert source now (every five minutes on the scheduler) |
| `sail artisan calendars:sync` | Read every calendar source now and schedule its upcoming events (every five minutes on the scheduler) |
| `sail artisan sites:check` | Check every website that website monitor slides list (every five minutes on the scheduler) |
| `sail artisan news:collect` | Queue a refresh of every news source (`--sync` to fetch in-process, `--source=nws_…` for one, `--force` to include failing feeds) |

Try the API with a device's token:

```sh
curl -H "Authorization: Bearer <token>" -H "Accept: application/vnd.api+json" http://localhost:8080/api/v1/screen
```

A device on your network reaches the API at `http://<your Mac's LAN IP>:8080/api/v1/...`.

### Where things live

```
app/Http/Controllers/Api/V1/   API controllers (thin)
app/Http/Resources/            JSON:API resources
app/Exceptions/                JSON:API error rendering for /api routes
app/Services/                  business logic (ownership and compatibility rules live here)
app/Templates/                 the template catalog: defaults, settings rules
app/Enums/                     fixed sets of values (weather units, news timing, logo source, …)
app/Console/Commands/          app:* commands
resources/js/Pages/            Inertia pages
resources/js/Components/       Atoms / Molecules / Organisms / Templates
resources/css/                 design tokens and base styles only
resources/images/brand/        logo SVGs: icon, simplified icon for small sizes (header), wordmark (sign-in), light/dark/transparent; public/favicon.svg and .ico
```

## Production

Hosted on [Laravel Cloud](https://cloud.laravel.com) in Bill's **personal** organization
(not the LUMA one), as the `marquee` app with one `production` environment:
<https://marquee-production-douhty.laravel.cloud>. `.cloud/config.json` points the
`cloud` CLI at it. Pushing to `main` deploys, and each deploy runs `php artisan migrate --force`.

Everything is sized to cost as little as possible and to sleep when idle:

| Piece | Setting |
|---|---|
| App compute | Flex 512 MiB, one replica, hibernation on (sleeps when idle) |
| Scheduler | On for the App compute; Cloud wakes it to run scheduled tasks |
| Queue | Flex managed queue (`QUEUE_CONNECTION` is `cloud`); it wakes on its own when jobs arrive. Needs `aws/aws-sdk-php` |
| Database | Neon serverless Postgres 18, 0.25 compute units, suspends after 5 idle minutes |

Production sets its own `SQIDS_SHUFFLE_KEY`, so public IDs there differ from local ones.
Don't change it, or every device's IDs change.

The tasks that run every five minutes (`weather:alerts`, `calendars:sync`, `sites:check`) wake the
App compute each time, so it sleeps less than it could. Spacing them out saves money.

Commands on Cloud can't answer prompts, so `user:create` doesn't work there. Create an account with:

```sh
cloud command:run production -n --cmd='php artisan tinker --execute="app(App\Actions\Fortify\CreateNewUser::class)->create([\"name\" => \"Name\", \"email\" => \"you@example.com\", \"password\" => \"…\", \"password_confirmation\" => \"…\"]);"'
```

The password stays in Cloud's command history, so change it on the Account page afterwards.
Use `cloud` CLI v0.5.3 or later; v0.5.0 fails on database cluster requests.

## Roadmap

What's done and what's next: [ROADMAP.md](ROADMAP.md).

## Documents

| Doc | What it covers |
|---|---|
| [docs/data-model.md](docs/data-model.md) | Screens, devices, slides, playlists, templates and news sources, their public IDs, and the rules between them |
| [docs/api.md](docs/api.md) | Principles, conventions, endpoints, the playlist, timing rules, device behavior |
| [docs/templates/weather.today.md](docs/templates/weather.today.md) | Today's weather: current conditions, high/low, sunrise/sunset, wind, humidity |
| [docs/templates/weather.forecast.md](docs/templates/weather.forecast.md) | 5- or 7-day forecast |
| [docs/templates/news.headlines.md](docs/templates/news.headlines.md) | Headlines from one or more sources, with logos and per-headline timing |
| [docs/templates/clock.cities.md](docs/templates/clock.cities.md) | The time in one to four cities, analog or digital |
| [docs/templates/monitor.site.md](docs/templates/monitor.site.md) | Up or down and response time for up to eight websites |
| [docs/templates/message.scroll.md](docs/templates/message.scroll.md) | Your own text scrolling across, with an optional title |
| [docs/templates/alert.md](docs/templates/alert.md) | What an interruption shows: a title and message in a strong color |
| [docs/templates/weather-conditions.md](docs/templates/weather-conditions.md) | Shared weather condition codes and icon fallbacks |
| [docs/open-questions.md](docs/open-questions.md) | Decisions still to make, each with a recommendation |

Templates are prototypes. Expect them to change; each has a version number so the
firmware and API can change at different times.
