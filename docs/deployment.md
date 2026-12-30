# ServiceLog Deployment & Self-Hosting Guide

ServiceLog ships as a single multi-architecture Docker image (`linux/amd64` and `linux/arm64`) published to GitHub Container Registry (`ghcr.io/crestanij/servicelog`). Inside one container, Supervisor runs `php-fpm`, `nginx`, and `laravel-queue`.

## 1. Host Prerequisites

### Ubuntu Docker Group Setup

Install Docker Engine and Docker Compose, then add your user to the `docker` group:

```bash
sudo usermod -aG docker "$USER"
```

> [!IMPORTANT]
> Group membership changes do **not** apply to your current SSH session. Run `exit` to log out completely, reconnect via SSH, and confirm `id` includes `(docker)` before running `docker compose`. Otherwise Docker will fail with a `/var/run/docker.sock` permission error.

## 2. Docker Compose Setup

Create a deployment directory on your server with `compose.yaml` and `.env` (no git clone required):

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

# Optional: set true when served exclusively over HTTPS (e.g. Cloudflare Tunnel)
# SESSION_SECURE_COOKIE=true

# Optional: enable AI invoice & handwritten logbook scanning
AI_VISION_DRIVER=gemini
GEMINI_API_KEY=
EOF

docker compose up -d
curl -fsS "http://127.0.0.1:${PORT:-8080}/up"
```

> [!NOTE]
> The container already defaults to `APP_ENV=production`, `APP_DEBUG=false`, `DB_CONNECTION=sqlite`, `DB_DATABASE=/data/database.sqlite`, `QUEUE_CONNECTION=database`, `SESSION_DRIVER=database`, and `SESSION_EXPIRE_ON_CLOSE=false`, so `.env` only needs your host-specific overrides (`APP_KEY`, `APP_URL`, `PORT`, `APP_TIMEZONE`, and any optional AI/Cloudflare keys).

### Custom `PORT` & `EXPOSE` Metadata Note

To run on a non-default port (e.g., `PORT=8081`), change `PORT=8081` in `.env` and restart with `docker compose up -d`. The container entrypoint substitutes `${PORT}` into Nginx automatically and Docker's `HEALTHCHECK` probes `http://127.0.0.1:${PORT:-8080}/up`.

Note that `docker compose ps` still displays unmapped `8080/tcp, 9000/tcp` `EXPOSE` metadata from the base image alongside your active port mapping (e.g. `0.0.0.0:8081->8081/tcp`). This is expected Docker metadata and does not expose port `8080` or `9000` on the host.

## 3. Persistent Volumes, Backups & Restore

`compose.yaml` persists two named Docker volumes:

- `app_data` mounted at `/data` — stores `/data/database.sqlite` together with SQLite WAL journal files (`database.sqlite-wal` and `database.sqlite-shm`). **Always mount the entire `/data` directory, never just the `.sqlite` file.**
- `app_storage` mounted at `/var/www/html/storage/app` — stores private vehicle photos, invoices, handwritten logbook scans, and thumbnails.

### Safe Online SQLite WAL Backup

Never copy a live WAL-mode SQLite file directly with `cp`. Use SQLite's online `.backup` API inside the running container:

```bash
BACKUP_DIR=./backups/$(date +%Y%m%d-%H%M%S)
mkdir -p "$BACKUP_DIR"

# 1. Consistent online SQLite backup
docker compose exec app sqlite3 /data/database.sqlite ".backup '/tmp/database.sqlite'"
docker compose cp app:/tmp/database.sqlite "$BACKUP_DIR/database.sqlite"
docker compose exec app rm -f /tmp/database.sqlite

# 2. Archive private uploaded attachments & photos
docker compose exec app tar -czf /tmp/storage-app.tar.gz -C /var/www/html/storage/app .
docker compose cp app:/tmp/storage-app.tar.gz "$BACKUP_DIR/storage-app.tar.gz"
docker compose exec app rm -f /tmp/storage-app.tar.gz
```

### Restoring from Backup

```bash
docker compose stop app

# Restore SQLite DB into /data (removing stale -wal/-shm files first)
docker compose run --rm --entrypoint sh app -c "rm -f /data/database.sqlite /data/database.sqlite-wal /data/database.sqlite-shm"
docker compose cp ./backups/<timestamp>/database.sqlite app:/data/database.sqlite

# Restore private attachments
docker compose cp ./backups/<timestamp>/storage-app.tar.gz app:/tmp/storage-app.tar.gz
docker compose run --rm --entrypoint sh app -c "tar -xzf /tmp/storage-app.tar.gz -C /var/www/html/storage/app && rm -f /tmp/storage-app.tar.gz && chown -R www-data:www-data /data /var/www/html/storage/app"

docker compose up -d
```

## 4. Cloudflare Proxy, Tunnel & Cloudflare Access

### Cloudflare Tunnel (`cloudflared`)

Point your `cloudflared` tunnel ingress service to `http://<container-name>:8080` (or your configured `PORT`). Nginx forwards `X-Forwarded-Proto`, `X-Forwarded-Host`, and `X-Forwarded-Port` using `if_not_empty`, and Laravel trusts Cloudflare headers automatically while resolving real client IPs from `CF-Connecting-IP`.

### Cloudflare Access (Optional Zero-Trust SSO)

1. In Cloudflare Zero Trust, create a Self-hosted Application for your ServiceLog hostname and copy the **Application Audience (AUD) Tag** and your **Team Domain** (`https://<team>.cloudflareaccess.com`).
2. Add to `.env` and restart:
   ```dotenv
   CF_ACCESS_ENABLED=true
   CF_ACCESS_TEAM_DOMAIN=https://your-team.cloudflareaccess.com
   CF_ACCESS_AUD=your-aud-tag
   ```
3. **First user vs. invited users**: If the database has no users yet, the first authenticated Cloudflare Access email is automatically created as an Administrator. Once at least one user exists, ServiceLog enforces invite-only access — create each household member's email in `/admin/users` (or via `php artisan user:create`) matching their Cloudflare Access identity email.
4. **`/up` Healthcheck**: Docker's internal `HEALTHCHECK` calls `http://127.0.0.1:${PORT}/up` directly inside the container, so no public bypass is required for Docker. Only add a Cloudflare Access **Bypass** policy for `/up` if you configure an external uptime monitor to probe `https://servicelog.example.com/up`.

## 5. AI Vision Providers & Queue Worker

The container runs `php artisan queue:work` automatically via Supervisor (`[program:laravel-queue]`) to process uploaded invoices and handwritten logbooks asynchronously. Configure one provider in `.env`:

### Google Gemini (Default, Recommended)

```dotenv
AI_VISION_DRIVER=gemini
GEMINI_API_KEY=your-gemini-api-key
GEMINI_MODEL=gemini-2.5-flash
```

### OpenAI

```dotenv
AI_VISION_DRIVER=openai
OPENAI_API_KEY=sk-...
OPENAI_VISION_MODEL=gpt-4.1-mini
```

### Anthropic Claude

```dotenv
AI_VISION_DRIVER=anthropic
ANTHROPIC_API_KEY=sk-ant-...
ANTHROPIC_VISION_MODEL=claude-sonnet-4-5
```

### Local Self-Hosted Ollama

```dotenv
AI_VISION_DRIVER=ollama
OLLAMA_BASE_URL=http://host.docker.internal:11434
OLLAMA_VISION_MODEL=llama3.2-vision
```

If no AI key is configured, ServiceLog still works completely: uploaded scans skip extraction and open directly in side-by-side manual entry mode.

## 6. CarJam MCP Plate Lookup (Admin UI — No `.env` Required)

ServiceLog uses a 3-tier NZ plate lookup waterfall:
1. **Primary — CarJam MCP** (`https://www.carjam.co.nz/mcp/`)
2. **Secondary — Polite public scraper fallback**
3. **Tertiary — Manual entry**

Administrators can configure CarJam MCP directly in the web UI at **Admin → Integrations** (`/admin/integrations`) without touching `.env` or a terminal:
- **Option 1 — Free CarJam Account (OAuth 2.1)**: Click **Connect CarJam Account**, sign in once with your standard CarJam account, and ServiceLog stores the encrypted access & refresh tokens in SQLite (`/data/database.sqlite`) and refreshes them automatically in the background.
- **Option 2 — Developer API Key / Bearer Token**: Paste a CarJam `API-KEY` or static Bearer token into **Admin → Integrations** (encrypted at rest via `APP_KEY`).
- Optional headless `.env` fallback variables (`CARJAM_MCP_API_KEY`, `CARJAM_MCP_ACCESS_TOKEN`, `PLATE_LOOKUP_AUTO_FETCH`) remain supported if you prefer environment-based provisioning.

## 7. Android PWA Installation

1. Ensure ServiceLog is served over HTTPS with a valid certificate (e.g. via Cloudflare Tunnel).
2. Open the site in Chrome on Android and sign in.
3. Tap **⋮ -> Install app** (or **Add to Home screen**).
4. ServiceLog launches in standalone mode without browser chrome and keeps your session active for 30 days (`SESSION_LIFETIME=43200`).

## 8. Headless User Management & Recovery CLI

Manage users or recover from a forgotten password without direct database edits:

```bash
# List all accounts
docker compose exec app php artisan user:list

# Create a household user or administrator
docker compose exec app php artisan user:create alex@example.com --name="Alex"
docker compose exec app php artisan user:create alex@example.com --name="Alex" --admin

# Reset a locked-out user's password
docker compose exec app php artisan user:reset-password alex@example.com

# Grant or revoke admin privileges
docker compose exec app php artisan user:admin alex@example.com
docker compose exec app php artisan user:admin alex@example.com --revoke

# Delete a user
docker compose exec app php artisan user:delete alex@example.com
```

## 9. Updating to a New Release

```bash
docker compose pull
docker compose up -d
```

Database migrations and Laravel caches (`config:cache`, `route:cache`, `view:cache`) run automatically inside `docker/entrypoint.sh` on startup.
