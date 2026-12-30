# ServiceLog

**ServiceLog** is a self-hosted, multi-vehicle service logbook, odometer analytics platform, and New Zealand compliance tracker built for households and enthusiasts.

## Features

- **Multi-Car Household Garage**: Manage unlimited vehicles with detailed specifications (VIN, chassis, oil grades, tyre sizes, photos, notes) in a shared invite-only household garage.
- **Unified Odometer Analytics & ECharts 6**: Combine CarJam/WOF inspection odometer history, service event readings, and manual check-ins into a single timeline with rolling km/day pace, proportional annual distance charts, 12-month projections, and cost-per-km spend breakdowns.
- **NZ Plate Lookup (CarJam MCP Primary)**: Enter any New Zealand number plate (`ABC123`) using a 3-tier waterfall — **1. CarJam MCP** (configured cleanly in **Admin → Integrations** via one-time free CarJam OAuth 2.1 or an API key, with zero `.env` editing required for household users), **2. Polite public scraper fallback**, and **3. Manual entry** (plus optional paste/photo import) complete with odometer rollback anomaly flagging.
- **AI Vision Invoice & Handwritten Logbook Ingestion**: Upload photos or PDFs of commercial NZ garage invoices (15% GST, DD/MM/YYYY) or handwritten service logbook pages. A background queue extracts single or multiple entries using **Gemini** (default), **OpenAI**, **Anthropic**, or self-hosted **Ollama**, then opens a side-by-side review screen before committing.
- **NZ WOF, Rego & RUC Compliance**: Traffic-light tracking for Warrant of Fitness / COF expiry, vehicle registration (Rego), and diesel/EV/PHEV Road User Charges (RUC) paid-to-km with projected run-out dates and `.ics` calendar export.
- **Predictive Maintenance Schedules**: Auto-seeded km and time intervals (tailored for ICE/hybrid vs. EV vehicles) that forecast upcoming due dates from your actual driving pace.
- **Trade Me Resale Dossier**: Print-ready vehicle maintenance & provenance report with an optional `Hide Costs` toggle for prospective buyers.
- **Desktop & Android PWA**: Installable standalone web app with 30-day persistent sessions, safe service worker caching, and mobile-first input ergonomics.

## Tech Stack

- **Backend**: PHP 8.5, Laravel 13, Inertia.js v3 (`inertiajs/inertia-laravel`), Laravel Wayfinder
- **Frontend**: Vue 3 (`<script setup lang="ts">`), TypeScript, Tailwind CSS v4, `shadcn-vue` (`new-york`, `neutral`, Reka UI), `@lucide/vue`, ECharts 6
- **Database & Storage**: SQLite in WAL mode (`PRAGMA journal_mode = WAL`, `foreign_keys = ON`), private local disk attachment storage with GD thumbnail generation
- **Packaging**: Single multi-stage, multi-arch (`linux/amd64`, `linux/arm64`) Docker image (PHP-FPM 8.5 + Nginx + Supervisor + Laravel Queue Worker)

## Local Development

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan wayfinder:generate --with-form
composer run dev
```

### Optional Demo Data

Populate two sample NZ vehicles (a diesel Toyota Hilux with RUC tracking and a hybrid Toyota Corolla), historical CarJam odometer readings, workshops, and service events:

```bash
php artisan db:seed --class=DemoSeeder
```

Demo login credentials: `demo@servicelog.nz` / `password123`.

### Running Tests & Typechecks

```bash
npx vue-tsc --noEmit
npm run build
php artisan test
```

## Docker Quickstart (Docker Already Installed)

Run ServiceLog directly from the pre-built multi-arch (`linux/amd64`, `linux/arm64`) GitHub Container Registry image without cloning the repository:

```bash
mkdir -p ~/servicelog && cd ~/servicelog

cat <<'EOF' > compose.yaml
services:
  app:
    image: ghcr.io/crestanij/servicelog:main
    env_file:
      - .env
    ports:
      - "${PORT:-8080}:${PORT:-8080}"
    volumes:
      - app_data:/data
      - app_storage:/var/www/html/storage/app
    restart: unless-stopped

volumes:
  app_data:
  app_storage:
EOF

APP_KEY="base64:$(openssl rand -base64 32)"
cat <<EOF > .env
APP_NAME=ServiceLog
APP_KEY=${APP_KEY}
APP_URL=http://localhost:8080
APP_TIMEZONE=Pacific/Auckland
PORT=8080
SESSION_LIFETIME=43200

# Optional: enable AI invoice & handwritten logbook scanning (Gemini 2.5 Flash default)
AI_VISION_DRIVER=gemini
GEMINI_API_KEY=
EOF

docker compose up -d
```

Verify the container is healthy and open `http://localhost:8080` (the first user to register becomes the Administrator, after which public registration closes automatically):

```bash
curl -fsS "http://127.0.0.1:${PORT:-8080}/up"
```

To update to the latest image later:

```bash
cd ~/servicelog && docker compose pull && docker compose up -d
```

> [!NOTE]
> **Ubuntu Docker permissions**: After adding your user to the `docker` group with `sudo usermod -aG docker "$USER"`, you must fully log out (`exit`) and reconnect via SSH before running `docker compose` (verify `id` shows `(docker)` to avoid `/var/run/docker.sock` permission errors).

> [!TIP]
> When running on a custom `PORT` (for example `PORT=8081`), `docker compose ps` will still show unmapped `8080/tcp, 9000/tcp` `EXPOSE` metadata alongside your active port binding (`0.0.0.0:8081->8081/tcp`). That is normal Docker image metadata and does not indicate a misconfiguration.

### Persistent Volumes & Safe Online Backups

`compose.yaml` mounts two persistent volumes:
- `app_data:/data` — SQLite database plus `-wal` and `-shm` journal files
- `app_storage:/var/www/html/storage/app` — private vehicle photos, invoices, logbook scans, and generated thumbnails

Create a consistent online SQLite backup without stopping the container:

```bash
docker compose exec app sqlite3 /data/database.sqlite ".backup '/tmp/servicelog-backup.sqlite'"
docker compose cp app:/tmp/servicelog-backup.sqlite ./servicelog-backup.sqlite
docker compose exec app rm -f /tmp/servicelog-backup.sqlite
```

## Cloudflare Proxy & Cloudflare Access

ServiceLog trusts Cloudflare forwarded headers (`CF-Connecting-IP`, `X-Forwarded-*`) and prevents edge caching of dynamic HTML/Inertia responses (`Cache-Control: private, no-store, max-age=0`, `Vary: Accept, X-Inertia`).

To enable zero-trust SSO with Cloudflare Access, set in `.env`:

```dotenv
CF_ACCESS_ENABLED=true
CF_ACCESS_TEAM_DOMAIN=https://your-team.cloudflareaccess.com
CF_ACCESS_AUD=your-application-audience-tag
```

`/up` remains unauthenticated so container healthchecks always succeed. See [docs/deployment.md](docs/deployment.md) for Cloudflare Tunnel and Access policy details.

## Android PWA Installation

1. Open your ServiceLog HTTPS URL in Chrome on Android.
2. Tap the **⋮** menu and select **Install app** (or **Add to Home screen**).
3. Launch ServiceLog from your home screen for a full-screen standalone experience with 30-day persistent sessions.

## Headless User Management CLI

Registration is **invite-only** after the first Administrator registers. Manage accounts via `/admin/users` or directly inside Docker:

```bash
docker compose exec app php artisan user:list
docker compose exec app php artisan user:create driver@example.com --name="Driver"
docker compose exec app php artisan user:create admin@example.com --name="Admin" --admin
docker compose exec app php artisan user:reset-password driver@example.com
docker compose exec app php artisan user:admin driver@example.com        # promote
docker compose exec app php artisan user:admin driver@example.com --revoke
docker compose exec app php artisan user:delete driver@example.com
```

## Documentation

- [docs/architecture.md](docs/architecture.md) — Request lifecycle, database schema, auth boundary, plate lookup, and AI ingestion design
- [docs/deployment.md](docs/deployment.md) — Production Docker deployment, backups, Cloudflare Tunnel/Access, AI providers, and troubleshooting
- [AGENTS.md](AGENTS.md) — Repository invariants and guidelines for AI coding agents
