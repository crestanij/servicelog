# ServiceLog — AI Agent Guide (`AGENTS.md`)

ServiceLog runs on **Golden Chassis v1.0** (`crestanij/laravel-vue-webapp` plugin). Platform/admin plumbing lives in `Core`-owned files listed in `.chassis-manifest.json`; domain features live outside `Core`.

## Stack Invariants

- **PHP 8.5 + Laravel 13** (`composer.json`)
- **Vue 3.5 + TypeScript** via **Inertia.js v3** (`@inertiajs/vue3`, `inertiajs/inertia-laravel`)
- **Tailwind CSS v4** (`@tailwindcss/vite`) + **shadcn-vue** (`new-york`, `neutral`, `reka-ui`)
- **Icons**: `@lucide/vue` exclusively
- **Typed Routing**: Laravel Wayfinder (`@laravel/vite-plugin-wayfinder`)
- **Database**: SQLite in WAL mode (`PRAGMA journal_mode = WAL`, `foreign_keys = ON`)
- **Charts**: ECharts 6 (`@core/components/EChart.vue`)
- **Auth**: Invite-Only Shared Household Garage + optional Cloudflare Access RS256 SSO (`routes/core.php`)
- **Admin Hub**: `/admin/users`, `/admin/integrations` (app-specific), `/admin/backups` (atomic `VACUUM INTO` `.zip` + `.json` + password-confirmed restore), `/admin/system`, `/admin/login-logs`, `/admin/about`
- **Packaging**: Byte-identical multi-stage, multi-arch (`linux/amd64`, `linux/arm64`) `Dockerfile` + standardized `compose.yaml` (`APP_IMAGE`, `PORT`, `/data` + `storage/app`, log rotation)

## Boundary Rules

- **Core-Owned (NEVER edit per-app — enforced by `tests/Feature/Core/ChassisIntegrityTest.php`)**:
  `app/Core/**`, `routes/core.php`, `resources/js/core/**`, `resources/js/pages/core/**`, `resources/js/layouts/{AppLayout.vue,AuthLayout.vue,admin/Layout.vue}`, `Dockerfile`, `docker/*`, `.dockerignore`, `.github/workflows/ci.yml`, `bootstrap/app.php`, `config/inertia.php`, `public/sw.js`, `public/offline.html`, `docs/backups.md`, `tests/Feature/Core/**`.
- **App-Owned**:
  `config/app_manifest.php`, `app/Models/` (`User extends CoreUser`), `app/Http/Controllers/` (including `Admin\AdminIntegrationController`), `app/Services/`, `app/Jobs/`, `routes/web.php`, `resources/js/pages/{Vehicles,ServiceEvents,Ingestions,Workshops,Admin/Integrations.vue,Dashboard.vue}`.

## Essential Commands

```bash
php artisan wayfinder:generate --with-form
npx vue-tsc --noEmit
npm run build
php artisan test

# Platform CLI (Docker: docker compose exec app php artisan ...)
php artisan app:backup --keep=7
php artisan app:restore /data/backups/<file>.zip
php artisan app:export-json
php artisan app:doctor
php artisan user:list
```

## Mandatory Rules

1. Import all icons from `@lucide/vue` — never `lucide-vue-next`.
2. Keep `/up` unauthenticated and exempt from `VerifyCloudflareAccess` and edge caching.
3. Never edit Core files listed in `.chassis-manifest.json`; update them inside the `laravel-vue-webapp` skill chassis instead.
4. Commit regenerated Wayfinder `resources/js/actions` and `resources/js/routes` before pushing, and verify `gh run list --limit 3` passes cleanly before telling the user to deploy.
5. Bump `VERSION` on release pushes (asserted by `ChassisIntegrityTest`).
