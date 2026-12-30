# ServiceLog — AI Agent Guide (`AGENTS.md`)

This document defines the architecture invariants, project layout, commands, and non-negotiable rules for AI coding agents working on ServiceLog.

## Stack Invariants

- **PHP 8.5 + Laravel 13** (`composer.json`)
- **Vue 3 + TypeScript** via **Inertia.js v3** (`@inertiajs/vue3`, `inertiajs/inertia-laravel`)
- **Tailwind CSS v4** (`@tailwindcss/vite`) + **shadcn-vue** (`new-york`, `neutral`, `reka-ui`)
- **Icons**: `@lucide/vue` exclusively
- **Typed Routing**: Laravel Wayfinder (`@laravel/vite-plugin-wayfinder`)
- **Database**: SQLite in WAL mode (`PRAGMA journal_mode = WAL`, `foreign_keys = ON`)
- **Charts**: ECharts 6 (`echarts`)
- **Auth**: Invite-Only Shared Household Garage + optional Cloudflare Access RS256 SSO
- **Packaging**: Single multi-stage, multi-arch (`linux/amd64`, `linux/arm64`) `Dockerfile` with PHP-FPM 8.5 + Nginx + Supervisor (`php-fpm`, `nginx`, `laravel-queue`), configurable `PORT` (default `8080`), and `/up` healthcheck

## Project Structure Map

```text
app/
  Console/Commands/      # Headless user CLI: user:list, user:create, user:reset-password, user:admin, user:delete
  Http/
    Controllers/         # Dashboard, Vehicles, PlateLookup, Odometer, ServiceEvents, Attachments, Schedules, Workshops, Ingestions, Auth, Admin
    Middleware/          # CloudflareCacheControl, VerifyCloudflareAccess, EnsureUserIsAdmin, HandleInertiaRequests
  Jobs/                  # ProcessServiceIngestionJob (async AI Vision extraction)
  Models/                # User, LoginAttempt, Vehicle, Workshop, ServiceEvent, OdometerReading, ServiceItem, ServiceAttachment, ServiceIngestion, MaintenanceSchedule
  Providers/             # AppServiceProvider (SQLite WAL pragmas guarded by file_exists)
  Services/
    Ingestion/           # DocumentExtractionService (gemini, openai, anthropic, ollama)
    PlateLookup/         # VehicleLookupService (CarJam API, polite fetch, deterministic paste parser, Guided Import)
    AttachmentService.php
    LoginAttemptService.php
    MaintenanceScheduleService.php
    OdometerAnalyticsService.php
    UserManagementService.php
config/
  inertia.php            # Lowercase resource_path('js/pages') for page_paths & testing.page_paths
  services.php           # cloudflare_access, ai_vision, plate_lookup
docker/
  entrypoint.sh          # LF line endings; envsubst ${PORT}, SQLite bootstrap, migrate, caches
  nginx.conf.template    # ${PORT}, 32M upload limit, if_not_empty X-Forwarded-* params
  php.ini                # OPcache + 32M uploads
  supervisord.conf       # php-fpm, nginx, laravel-queue (www-data)
resources/
  js/
    actions/             # Wayfinder generated controller actions (commit after route changes)
    routes/              # Wayfinder generated named routes (commit after route changes)
    components/          # UI primitives (shadcn-vue) & feature components
    layouts/             # AppLayout, AuthLayout
    pages/               # Exact-case Vue 3 Inertia pages (Auth/, Admin/, Vehicles/, ServiceEvents/, Ingestions/, Workshops/, Dashboard.vue)
routes/
  web.php                # All authenticated/guest/admin routes
tests/
  Feature/               # HealthcheckAndSqliteTest, CloudflareAccessTest, AuthenticationTest, VehicleAndOdometerTest, PlateLookupTest, ServiceEventAndIngestionTest
VERSION                  # Semantic version read by config('app.version')
```

## Essential Commands

```bash
# Regenerate Wayfinder typed routes/actions after changing routes or controllers
php artisan wayfinder:generate --with-form

# Frontend typecheck & production build
npx vue-tsc --noEmit
npm run build

# Run full PHPUnit test suite
php artisan test

# Check GitHub Actions CI & GHCR multi-arch build status after pushing
gh run list --limit 3
```

## Mandatory Rules for AI Agents

1. **Import all icons from `@lucide/vue`** — never install or import from `lucide-vue-next`.
2. **Keep `/up` unauthenticated** and exempt from `VerifyCloudflareAccess` and edge cache headers so Docker `HEALTHCHECK` and uptime checks never fail.
3. **Keep `public/sw.js` safe** — never cache `/up`, `/login`, `/logout`, `*/poll`, non-GET requests, or `X-Inertia` responses.
4. **Persist the full `/data` directory in Docker** (not just the `.sqlite` file) so SQLite `-wal` and `-shm` files remain intact across restarts.
5. **Keep `if_not_empty` on `HTTP_X_FORWARDED_*` FastCGI params** in `docker/nginx.conf.template` so direct LAN/HTTP requests do not send empty forwarded headers into Laravel's `trustProxies`.
6. **Keep the `file_exists($database)` guard** around SQLite `PRAGMA` statements in `App\Providers\AppServiceProvider::boot()` so CLI/build commands succeed before the SQLite file is created.
7. **Keep `config/inertia.php` `page_paths` and `testing.page_paths` set to `resource_path('js/pages')`** and enforce exact-case `Inertia::render(...)` component filenames for case-sensitive Linux CI and Docker builds (guarded by `HealthcheckAndSqliteTest`).
8. **Commit regenerated Wayfinder `resources/js/actions` and `resources/js/routes`** before pushing, and verify `gh run list --limit 3` passes cleanly before telling the user to run `docker compose pull`.
9. **Increment `VERSION` cleanly on release pushes** unless explicitly asked otherwise, keeping `VERSION` synchronized with `config('app.version')`.
