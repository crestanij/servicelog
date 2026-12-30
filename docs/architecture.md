# ServiceLog Architecture

This document describes the backend/frontend request lifecycle, database design, authentication and Cloudflare Access boundary, Hybrid Free NZ plate lookup pipeline, AI Vision ingestion workflow, and private attachment storage.

## 1. Request Lifecycle

```text
Browser / Android PWA
  │
  ▼  (HTTPS via Cloudflare Proxy / cloudflared / Nginx)
Nginx (docker/nginx.conf.template)
  ├─ /build/assets/*        -> Immutable 1-year static cache
  ├─ /sw.js, /manifest.*    -> Cache-Control: no-cache
  ├─ /up                    -> FastCGI to PHP-FPM (access_log off)
  └─ /*                     -> FastCGI to PHP-FPM (with if_not_empty X-Forwarded-*)
       │
       ▼
Laravel 13 Middleware Pipeline (bootstrap/app.php)
  1. trustProxies(at: '*', X-Forwarded-For/Host/Port/Proto)
  2. CloudflareCacheControl (private, no-store, max-age=0 + Vary: Accept, X-Inertia)
  3. VerifyCloudflareAccess (prepended ahead of AuthenticatesRequests; skips /up)
  4. auth / guest / admin (EnsureUserIsAdmin)
  5. HandleInertiaRequests (shares auth.user, flash, app version)
  6. AddLinkHeadersForPreloadedAssets
       │
       ▼
Controller -> Service Layer -> SQLite (WAL) / Private Local Disk
       │
       ▼
Inertia::render('Exact/CasePage', $props)
  ├─ Initial load -> Blade shell (resources/views/app.blade.php) + Vite bundle
  └─ XHR visit    -> JSON payload consumed by Vue 3 + TypeScript + Wayfinder routes
```

- **Laravel Wayfinder** generates typed route/controller helpers under `resources/js/actions/` and `resources/js/routes/` via `php artisan wayfinder:generate --with-form`, keeping Vue forms and navigation strictly synchronized with `routes/web.php`.
- **Inertia Page Resolution**: `config/inertia.php` pins both `page_paths` and `testing.page_paths` to `resource_path('js/pages')`. Every `Inertia::render(...)` call must match the exact filename casing on disk for Linux CI and Docker builds.

## 2. Database Schema & SQLite WAL Pragmas

ServiceLog uses SQLite as its single-file relational database with WAL concurrency configured in `App\Providers\AppServiceProvider::boot()`. Pragmas are strictly guarded by `$database !== ':memory:' && file_exists($database)` so Artisan discovery and Docker image build steps never crash before `/data/database.sqlite` exists:

```sql
PRAGMA journal_mode = WAL;
PRAGMA synchronous = NORMAL;
PRAGMA busy_timeout = 5000;
PRAGMA foreign_keys = ON;
PRAGMA temp_store = MEMORY;
```

### Core Tables

| Table | Purpose |
| :--- | :--- |
| `users` | Household accounts (`is_admin` boolean; lowercase normalized `email`). |
| `login_attempts` | Audit log for password & Cloudflare Access logins (`status`, `auth_method`, `failure_reason`, `ip_address`, `user_agent`). |
| `vehicles` | NZ fleet records (`plate` unique uppercase, specs JSON, WOF/Rego expiry, RUC paid-to-km & licence, private `photo_path`). |
| `workshops` | Garages, DIY, dealerships, and testing stations linked to service events. |
| `service_events` | Dated maintenance/repair entries with optional `odometer_km`, NZD costs, GST flag, summary, and mechanic advisories. |
| `odometer_readings` | Unified odometer timeline combining `carjam_import`, `service_event` (1-to-1 synced via `service_event_id`), and `manual` check-ins. |
| `service_items` | Line-item parts, consumables (oil grade/viscosity, part numbers, brands), labour, and fees with warranty tracking. |
| `service_attachments` | Private invoices, logbook scans, and photos linked to `service_events` with optional GD thumbnail paths. |
| `service_ingestions` | Staged AI extraction jobs (`pending`, `processing`, `ready_for_review`, `committed`, `failed`) holding uploaded files and extracted JSON drafts. |
| `maintenance_schedules` | Per-vehicle km and/or month maintenance intervals evaluated against rolling driving pace (`OdometerAnalyticsService`). |

## 3. Authentication & Cloudflare Access Boundary

ServiceLog uses an **Invite-Only Shared Household Garage** model:

1. **Bootstrap Admin**: When `users` is empty, `GET/POST /register` is open and the first registered user is automatically granted `is_admin = true` via `UserManagementService::createUser()`.
2. **Invite-Only Enforcement**: Once at least one user exists, `GET /register` redirects to `/login` with a status message, and `POST /register` returns `403`. Additional household members are added by an Admin via `/admin/users` or Artisan CLI (`php artisan user:create`).
3. **Case-Insensitive Email & Throttling**: All login, registration, admin creation, and Cloudflare SSO flows normalize emails via `mb_strtolower(trim($email))`. Password logins throttle per `email|client_ip` using `CF-Connecting-IP ?: $request->ip()` and log every attempt to `login_attempts`.
4. **Cloudflare Access (`VerifyCloudflareAccess`)**:
   - Enabled via `CF_ACCESS_ENABLED=true`, `CF_ACCESS_TEAM_DOMAIN`, and `CF_ACCESS_AUD`.
   - Always bypasses `/up` so healthchecks stay unauthenticated.
   - Reads the JWT from `Cf-Access-Jwt-Assertion` or `CF_Authorization` cookie (never trusting raw email headers without signature verification).
   - Verifies RS256 signatures against cached JWKS (`/cdn-cgi/access/certs`), automatically performing a one-time cache refresh when a rotated `kid` is encountered.
   - Enforces strict claims: required unexpired `exp`, `nbf <= now + 30s`, exact `iss`, and `aud` match.
   - In invite-only mode (when users exist), unregistered emails receive HTTP `401` and record a `failed` login attempt with `failure_reason = invite_only_unregistered`.

## 4. Hybrid Free NZ Plate Lookup Pipeline

`App\Services\PlateLookup\VehicleLookupService` resolves NZ number plates without requiring paid APIs or bypassing anti-bot protections:

1. **Official CarJam API (Optional)**: When `CARJAM_API_KEY` is configured, queries `https://www.carjam.co.nz/api/car/` (or `test.carjam.co.nz` when `CARJAM_TEST_MODE=true`), caching results for 1 hour and mapping vehicle specs + odometer history.
2. **Polite Public Fetch (Best-Effort)**: When `PLATE_LOOKUP_AUTO_FETCH=true`, performs a single cached request with a polite `User-Agent`. If a Cloudflare Turnstile/browser challenge or non-2xx response is detected, it immediately stops and never attempts to bypass anti-bot controls.
3. **Guided Import Fallback**: Returns direct links to CarJam, RightCar, and NZTA CheckExpiry. Users can:
   - **Copy & paste page text** (`POST /plate-lookup/parse-text`): Parsed first by a zero-token deterministic parser (`parseCarJamTextDeterministically`) that extracts make, model, year, VIN, fuel type, WOF/Rego expiry, and dated odometer rows. Falls back to AI text extraction only when unstructured text yields no deterministic match.
   - **Upload a screenshot or windscreen label** (`POST /plate-lookup/parse-image`): Extracted via the configured AI Vision provider.
4. **Odometer Anomaly Flagging**: All imported odometer rows are sorted chronologically and annotated with `anomaly: true` (and `selected: false`) whenever a reading drops below a prior maximum reading, protecting analytics from rollback/typo data points.

## 5. AI Vision Multi-Provider Ingestion Flow

`App\Services\Ingestion\DocumentExtractionService` supports four pluggable vision drivers via `AI_VISION_DRIVER`:

- `gemini` (default, `gemini-2.5-flash`)
- `openai` (`gpt-4.1-mini`)
- `anthropic` (`claude-sonnet-4-5`)
- `ollama` (self-hosted local vision model such as `llama3.2-vision`)

### Processing Lifecycle

1. User uploads 1–8 images or PDFs at `POST /ingestions` (`source_type`: `invoice` or `handwritten_logbook`). Files are stored privately under `storage/app/servicelog/ingestions/`.
2. `ProcessServiceIngestionJob` runs via the Supervisor-managed `laravel-queue` worker (or synchronously if `QUEUE_CONNECTION=sync` or AI is unconfigured, falling back cleanly to manual side-by-side entry).
3. The frontend polls `GET /ingestions/{ingestion}/poll` (excluded from service worker caching) until status reaches `ready_for_review` or `failed`.
4. If no vehicle was pre-selected, the job matches `detected_plate` against active household vehicles automatically.
5. On the review screen, users edit extracted dates, costs, line items, and multi-entry logbook rows side-by-side with the original document, then submit `POST /ingestions/{ingestion}/commit`.
6. Committing atomically creates each `ServiceEvent`, its `ServiceItem` rows, a synced `OdometerReading`, and copies the source scans into `ServiceAttachment` records with GD thumbnails.

## 6. Private Attachment Storage

All uploaded vehicle photos, service attachments, thumbnails, and staged ingestion documents are stored on Laravel's private `local` disk (`storage/app/servicelog/...`), never inside `public/`.

- Files are streamed only through authenticated routes (`GET /vehicles/{vehicle}/photo`, `GET /attachments/{attachment}`, `GET /attachments/{attachment}/thumbnail`, `GET /ingestions/{ingestion}/files/{index}`) with `Cache-Control: private, max-age=3600`.
- `AttachmentService` uses PHP's `gd` extension to generate 480px max-edge JPEG thumbnails for uploaded images, keeping vehicle timelines fast on mobile connections.
