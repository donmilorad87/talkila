# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Repository Overview

**Talkila** — a peer-to-peer marketplace for booking 1-on-1 video/voice calls with teachers and specialists. The original Twilio microservice (talkila.twiliobackend) has been merged into `talkila.backend/` and removed.

| Directory | Purpose |
|-----------|---------|
| `talkila.backend/` | Combined Laravel 13 app (main site + Twilio call server) |
| `Docker/` | Docker infrastructure (Nginx, Laravel, MariaDB init, configs) |
| `scripts/`, `deploy/`, `.github/` | CI/CD: release bundle, SSH deploy, workflow (see `DEPLOYMENT.md`) |
| `tests/e2e/` | Playwright E2E tests (root `package.json`) |

## Docker Development

```bash
# Start everything
docker compose up --build -d

# Served via ~/Desktop/reverse-proxy (talkila binds 127.0.0.8). Hosts: "192.168.0.109 local.talkila.com"
# App:          https://local.talkila.com
# phpMyAdmin:   https://local.talkila.com/phpmyadmin/ (server mariadb, credentials from .env)
# Supervisord:  https://local.talkila.com/supervisor/ (admin / talkila)

# Run artisan inside container — ALWAYS as www-data: root-created logs/views break php-fpm (HTTP 500)
docker compose exec -u www-data laravel php artisan <command>

# Composer
docker compose exec laravel composer <command>

# Run tests (PHPUnit uses the talkila_test database; TestCase refuses any DB not named *_test)
docker compose exec -u www-data laravel vendor/bin/phpunit --testsuite Api,Web
npx playwright test                     # E2E against the running stack
npm run lint                            # ESLint + Stylelint + Pint (any error fails CI)
npm run test:groups -- gdpr,calls       # test groups (tests/groups.json): all kinds of those groups; `all`, --kind=php|e2e|unit, --list
node scripts/test-groups.mjs --check    # every test file must be in a group (CI lint job); manual CI runs take "Test groups"

# Migrations
docker compose exec -u www-data laravel php artisan migrate
docker compose exec -u www-data laravel php artisan db:seed

# Logs
docker compose logs -f laravel
docker compose logs -f nginx

# Rebuild after Dockerfile changes
docker compose up --build -d
```

### Docker Architecture

- **Nginx** — SSL termination (self-signed for local.talkila.com), reverse proxy to PHP-FPM, phpMyAdmin, Supervisord
- **Laravel** (PHP 8.6-FPM; production is PHP 8.5, and `composer.json` pins `config.platform.php` to 8.5 so the lock file stays installable there) — Supervisord manages: php-fpm, 2x queue workers (database queue), scheduler (every minute)
- **MariaDB 12.3 LTS** — Database, locally, in CI and in production (Hostinger: 12.3.4; DB_CONNECTION=mysql)
- **phpMyAdmin** — Database management UI

## Common Commands

```bash
# Frontend assets (Vite + Sass in public/frontend; the built files are committed)
cd talkila.backend/public/frontend && npm run build && npm run css

# Swagger API docs
docker compose exec laravel php artisan l5-swagger:generate

# Realtime hub (Swoole, own PHP 8.5 image) and its tests
docker compose --profile hub up -d hub
scripts/test-hub.sh

# Queue
docker compose exec laravel php artisan queue:work database
```

### Code Style

Blazing Sun unified standard (see the blazing-sun-ecosystem skill): `.editorconfig` (UTF-8, LF, 4 spaces; YAML/JSON/MD 2),
PHP via **Pint** (`talkila.backend/pint.json`, `laravel` preset), JS via ESLint (`eslint.config.js`), SCSS/CSS via Stylelint
(`.stylelintrc.json`, BEM class names). `npm run lint` runs all three (blocking in CI; `===` everywhere, only `x == null` may stay loose); `npm run lint:fix` applies the
autofixes.

## Architecture

### Tech Stack

- **Laravel 13.46** on **PHP 8.6** locally / in CI, **PHP 8.5** in production
- **MariaDB 12.3 LTS** locally, in CI and in production (Hostinger MariaDB 12.3.4)
- No Redis: cache and sessions are files, the queue is the `jobs` table — the same drivers as production
- **Realtime hub** (`hub/hub.php`, Swoole, PHP 8.5) + server-sent events (`GET /realtime/stream`): BROADCAST_DRIVER=hub; see README "Realtime"
- **Spatie MediaLibrary v11** for file/image uploads
- **OpCodes Log Viewer v3** (replaced arcanedev/log-viewer)

### Route System

Routes loaded via `RouteServiceProvider::map()`:

| File | Middleware | Purpose |
|------|-----------|---------|
| `routes/api.php` | `api` | REST API v1 + Twilio routes (`v1/twilio/*`) |
| `routes/auth.php` | `web` | Login, register, OAuth, password reset |
| `routes/admin.php` | `web, auth, role:Admin` | Admin dashboard & CRUD |
| `routes/affiliates.php` | `web, auth, role:Affiliate` | Affiliate management |
| `routes/private.php` | `web, auth, role:Student\|Teacher\|Affiliate` | Authenticated user actions |
| `routes/public.php` | `web` | Public pages |
| `routes/frontend-api.php` | `web` | Frontend AJAX endpoints |
| `routes/web.php` | `web` | Blade view routes |

### Twilio Routes (merged from twiliobackend)

All under `v1/twilio/` prefix with `auth:api` middleware:

| Method | Endpoint | Handler |
|--------|----------|---------|
| POST | `/v1/twilio/socket-event` | `TwilioController@handleEvents` |
| POST | `/v1/twilio/room-status` | `TwilioController@roomStatus` |
| POST | `/v1/twilio/network-quality` | `SocketNetworkQualityController@store` |
| POST | `/v1/twilio/user-rooms` | `TwilioController@userRooms` |

### Controller Namespaces

- `Api\V1\Admin\*` — Admin API (CRUD for users, talks, categories, reports)
- `Api\V1\Auth\*` — Authentication (login, register, social auth)
- `Api\V1\FrontendApiCalls\*` — Frontend-specific API
- `Admin\*` — Admin Blade view controllers
- `TwilioController` — Call lifecycle (root namespace, merged from twiliobackend)
- `Socket*Controller` — Socket room/participant/protocol/quality helpers

### Model Layer

- **78 models** in `app/Models/`
- `app/ModelsApi/` — API-specific model variants
- Key: `User`, `Talk`, `Booking`, `Feedback`, `Availability`, `Wallet`, `SocketRoom`, `SocketParticipant`

### Entity Classes (Value Objects & Services)

`app/Entity/` contains typed constants and service wrappers:
- **Enums**: `CallTypes`, `TalkTypes`, `UserTypes`, `StateTypes`, `RoomStates`, `ParticipantStates`, `Events` (50+ call events), `NetworkQualityLevels`
- **Services**: `Twilio.php` (SDK wrapper: rooms, tokens, kick, SMS), `Notification.php` (Firebase + APNS push)
- **Domain**: `CancellationReasons`, `PaymentTypes`, `SocialProviders`, `UserRoles`

### Scheduled Commands

Defined in `app/Console/Kernel.php`, run **in-process** (`$schedule->call(fn () => Artisan::call(...))`): Hostinger disables
`proc_open`/`exec`, so `$schedule->command()` (a child process) fails there. `ScheduleRunsInProcessTest` guards it.
- Every minute (no overlap): `check_talk_start_time_one_minute`, `check_talk_start_time_ten_minutes`, `calendars:fetch`, `notify:duration`, `start:newroom`
- Every 10 min (no overlap): `bookings:refund` (teacher no-show → refund request for admin review, never money)
- Every 15 min (no overlap): `complete:bookings` (finished talks → completed, teacher share credited to the `payout_ledger`)
- Every 5 min (no overlap): `payout:process` (sends teacher payout requests to PayPal with their idempotency key, polls until paid/failed; `App\Services\PayoutProcessor`)
- Every 30 min: `remove:not_verified_users`
- Daily: `static:metric`, `update:users_inactive`, `calendars:sync`

### Event-Driven Architecture

Pattern: **Event → Job → Mail**

- 22 broadcast events in `app/Events/` (call lifecycle + screen share + raise hand)
- 22 queued jobs in `app/Jobs/`
- 47 mail classes in `app/Mail/`
- Broadcasting via the realtime hub, at once (ShouldBroadcastNow) and after commit; browsers get it over SSE
- Channel: `room.{roomId}` for live call state updates

### Key Integrations

- **Twilio** — Video rooms, JWT tokens, participant management, SMS
- **Stripe/PayPal/Adyen** — Payment gateways + wallet/coins system
- **Google Calendar** — Teacher availability sync
- **Socialite** — Google, Facebook, Apple, LinkedIn, Instagram OAuth
- **Firebase + APNS** — Push notifications (Android + iOS VoIP)
- **Spatie Media Library v11** — File/image uploads
- **Realtime hub** — Swoole on a socket file, `~/talkila-hub` on the host (deploy + hPanel keepalive cron)

### Call Flow

1. User creates **Booking** (pays, selects time slot)
2. Frontend calls `POST /v1/twilio/socket-event` to prepare the call
3. `TwilioController` creates SocketRoom, Twilio video room + JWT tokens
4. Participants join; all events flow through `handleEvents()`
5. Events broadcast via WebSockets to connected clients
6. On call end, email notifications sent

## Key Environment Variables

- `DB_CONNECTION=mysql`, `DB_HOST=mariadb` — MariaDB via Docker
- `TWILIO_ACCOUNT_SID`, `TWILIO_AUTH_TOKEN`, `TWILIO_API_SID`, `TWILIO_API_SECRET`
- `STRIPE_KEY`, `STRIPE_SECRET`, `PAYPAL_*`
- `GOOGLE_*`, `FACEBOOK_*`, `APPLE_*`, `LINKEDIN_*` — Social OAuth
- `FIREBASE_ACCESS_KEY`, `APNS_TOPIC`, `APNS_CERT_NAME` — Push notifications
- `BROADCAST_DRIVER=hub` (production, local with `docker compose --profile hub up -d hub`); CI uses BROADCAST_DRIVER=log

## Database Notes

- **MariaDB 12.3** locally (Docker, `mariadb:12.3`), in CI (same image) and in production (12.3.4). All 216 migrations and the seeders run on it.
- Migrations must stay database-agnostic: use the schema builder (`->change()`), never engine-specific raw SQL.

## CI/CD

- `.github/workflows/ci-cd.yml`: PR / push to master → lint (blocking) + PHPUnit + Playwright inside the Docker image; tag `vX.Y.Z` → also release check + deploy.
- Deploy = `scripts/build-release.sh` (git-tracked files + `composer --no-dev`) then `scripts/deploy.sh` (artisan down → rsync changed files over SSH → migrate/caches → up → smoke test). Never touches `.env`, `storage/`, user uploads.
- Production: https://talkila.blazingsun.space (Hostinger, PHP 8.5). Root `.htaccess` = `deploy/root.htaccess` (serves `public/`). Setup: `DEPLOYMENT.md`.
- Translations (`resources/lang`, `public/build/lang`) are committed on purpose: they are runtime files with no generator.

## PSR-4 Warnings

Several files in `app/Virtual/Resources/` have typos in filenames (`Rersource.php` instead of `Resource.php`).

## Stripe Webhooks (local)

```bash
stripe login
stripe listen --forward-to https://local.talkila.com/stripe/webhook --skip-verify
```
