# Docker + Nginx Multi-Tenant Migration & Operations Guide

## 1. Docker Architecture

All services run inside an isolated private Docker bridge network (`internal`). Only **Nginx** (`80` and `443`) is published externally; PHP-FPM (`9000`), Nuxt Nitro SSR (`3000`), PostgreSQL 15 (`5432`), and Redis 7 (`6379`) never expose ports to the public internet.

```
Browser (https://xyz.com, https://abc.com, https://jobs.companyc.com, https://portal.example.com)
   │
   ▼ :80 / :443
[ nginx ] (Public Reverse Proxy + TLS + Rate Limiting + Host Allowlist + Gzip)
   ├── /api/*, /auth/*, /sanctum/* ──► FastCGI ──► [ app:9000 ] (Laravel PHP-FPM + phpredis)
   ├── /admin/*, /company/*        ──► FastCGI ──► [ app:9000 ] (Admin & Company Portals)
   ├── /storage/*, /build/*        ──► Static Alias /var/www/html/public (X-Content-Type-Options: nosniff)
   └── /* (White-label tenant UI)  ──► HTTP    ──► [ frontend:3000 ] (Nuxt 3 SSR + Static Assets)
                                                       └── SSR internal API calls ──► http://nginx/api/* (X-Internal-Proxy-Secret)

Background Workers (shared storage + DB + Redis):
  - [ queue ]     php artisan queue:work redis --queue=default,emails,imports
  - [ scheduler ] php artisan schedule:work (credits:process-expiry hourly, subscriptions:process-expiry daily)
```

---

## 2. Docker Compose Services (`docker-compose.yml`)

| Service | Container | Role | Exposed Host Ports |
|---|---|---|---|
| `nginx` | `job-portal-nginx` | Public reverse proxy, TLS termination, rate limiting, static caching | `80`, `443` |
| `app` | `job-portal-fpm` | Laravel 13 PHP 8.3-FPM + OPcache + `phpredis` | None (internal `9000`) |
| `frontend` | `job-portal-nuxt` | Nuxt 3 / Vue 3 Nitro production SSR server | None (internal `3000`) |
| `db` | `job-portal-postgres` | PostgreSQL 15 database | None (internal `5432`) |
| `redis` | `job-portal-redis` | Redis 7 cache, sessions, and queue broker | None (internal `6379`) |
| `queue` | `job-portal-queue` | Laravel queue worker for emails, imports, exports | None |
| `scheduler` | `job-portal-scheduler` | Laravel scheduler daemon | None |

---

## 3. Nginx Configuration Files

- `nginx/Dockerfile`: Builds `nginx:1.27-alpine` with `openssl`, `curl`, and `envsubst` template rendering.
- `nginx/docker-entrypoint.sh`: Generates fallback TLS certs if Let's Encrypt certs are not mounted yet, writes `platform-hosts.map`, `https-redirect.conf`, and `host-allowlist-check.conf`, and runs `nginx -t`.
- `nginx/nginx.conf`: Global worker tuning, custom access logs (`$host`, upstream timing), `client_max_body_size 50M`, gzip compression, and Docker/proxy `set_real_ip_from`.
- `nginx/conf.d/laravel.conf`: Upstreams (`php_fpm`, `nuxt_frontend`), `api_limit` (120 req/min) & `auth_limit` (20 req/min) rate-limit zones, protocol/host sanitization maps, and `$allowed_tenant_host` allowlist map.
- `nginx/conf.d/default.conf.template`:
  1. **Internal Docker SSR Gateway** (`server_name nginx app-nginx;`, restricted strictly to private Docker subnets).
  2. **Central Platform Ingress** (`PLATFORM_DOMAINS`: Super Admin `/admin/*`, Company Portal `/company/*`, SaaS landing page, preview `/?preview_token=...`).
  3. **Multi-Tenant White-Label Ingress** (`default_server`): Enforces host syntax + `$allowed_tenant_host`, blocks `/admin/*`, serves tenant portals via Nuxt SSR, routes `/api/*`, `/auth/*`, `/storage/*` internally to Laravel/static storage.
- `nginx/snippets/laravel-fastcgi.conf` & `nginx/snippets/tenant-locations.conf`: Shared FastCGI header forwarding (`HTTP_HOST`, `HTTP_X_FORWARDED_HOST`, `HTTP_X_FORWARDED_PROTO`, `HTTP_X_REAL_IP`, `HTTP_X_FORWARDED_FOR`), no-cache headers on `/api/*`, PHP execution denial in `/storage/*`.

---

## 4. Laravel PHP-FPM Configuration

- `main-admin/Dockerfile`: Multi-stage build compiling Vite assets (`node:20-alpine`) and installing PHP 8.3-FPM (`pdo_pgsql`, `pdo_sqlite`, `mbstring`, `exif`, `pcntl`, `bcmath`, `gd`, `intl`, `zip`, `opcache`, **`phpredis`**).
- `main-admin/docker/php/php.ini` & `opcache.ini`: `upload_max_filesize=50M`, `post_max_size=55M`, `expose_php=Off`, OPcache JIT enabled.
- `main-admin/docker/php/www.conf`: Dynamic pool (`pm.max_children=25`, `ping.path=/fpm-ping` for container healthcheck).
- `main-admin/docker/entrypoint.sh`: Ensures writable `storage/` and `bootstrap/cache/`, syncs built Vite static assets into the shared `laravel_public` volume for Nginx, creates `public/storage` symlink, and caches config/routes/views in production.

---

## 5. Vue 3 / Nuxt 3 Relative API Configuration

Browser code never calls a central API domain (`localhost:8000` or `api.platform.com`).

- `Frontend/nuxt.config.ts`:
  - `runtimeConfig.apiUrl`: Defaults to `http://nginx` (SSR server-side only via `NUXT_API_URL`).
  - `runtimeConfig.public.apiUrl`: Defaults to `""` (empty string -> browser requests use same-origin relative `/api/*` paths).
- `Frontend/utils/api.ts`: Single centralized API helper providing:
  - `portalFetch()` — SSR uses `http://nginx` with `X-Forwarded-Host` + `X-Portal-Hostname` + `X-Internal-Proxy-Secret`; browser uses relative `/api/...`.
  - `portalBlobFetch()` — Relative authenticated file downloads (`.ics`, resume `.pdf`/`.docx`, offer letters).
  - `getSocialAuthUrl()` — Same-origin `/auth/{provider}/redirect` OAuth links.
  - `resolveStorageUrl()` — Same-origin `/storage/...` paths.

---

## 6. Tenant Domain Resolution & Security

1. `main-admin/bootstrap/app.php`: Configures `trustProxies` for Docker/proxy CIDRs (`TRUSTED_PROXIES`) and `SecurityHeadersMiddleware`.
2. `main-admin/app/Support/CompanyResolver.php`:
   - On live tenant domains, ignores client-supplied `X-Portal-Hostname` overrides and resolves strictly from verified HTTP `Host` (`$request->getHost()`).
   - Accepts forwarded `X-Portal-Hostname` only during PHPUnit testing, verified central platform host preview, or authenticated internal SSR requests carrying `X-Internal-Proxy-Secret`.
   - Enforces company approval, active flags, `allow_company_subdomain`, `allow_custom_domain`, domain DNS verification (`is_verified`), and plan domain entitlements.
3. `main-admin/app/Support/MediaUrl.php`: Emits root-relative `/storage/...` paths in API JSON payloads so media never leaks central hosts or pollutes Redis cache (`theme_config:company:{id}:{host}`).
4. `main-admin/config/cors.php` & `sanctum.php`: Removes production wildcard `allowed_origins: ['*']`, reads `CORS_ALLOWED_ORIGINS`, and enables `Sanctum::currentRequestHost()`.

---

## 7. SSL & Custom Domain Management

1. **Ownership Verification**: Tenants add a custom domain in Company Portal -> Domains, configure a `CNAME` to the platform host or `TXT` (`ariseup-verify=<token>`), and click **Verify DNS** (`CompanyDomainController::verify`). Only verified, active domains are written to Nginx's allowlist.
2. **Provisioning & Renewal (`php artisan domains:provision-ssl`)**:
   - Generates `storage/app/infra/nginx/allowed-hosts.map` (Nginx host allowlist) and `storage/app/infra/nginx/ssl-tenants.conf` (443 TLS vhosts only for domains with issued certs so reloads never break).
   - Automatically triggered when domains are added, verified, toggled, or deleted.
3. **Let's Encrypt (Certbot Webroot)**:
   ```bash
   # Issue cert for main platform & verified tenant custom domain
   docker run --rm \
     -v "$(docker compose ps -q nginx >/dev/null && echo job-portal-prod_certbot_certs):/etc/letsencrypt" \
     -v "job-portal-prod_certbot_webroot:/var/www/certbot" \
     certbot/certbot certonly --webroot -w /var/www/certbot \
     -d jobs.companyc.com -d www.jobs.companyc.com \
     --email ops@portal.example.com --agree-tos --no-eff-email

   # Sync SSL blocks and reload Nginx cleanly
   docker compose exec app php artisan domains:provision-ssl
   docker compose exec nginx nginx -t && docker compose exec nginx nginx -s reload
   ```
   - Add a host cron (`0 3 * * *`) running `certbot renew --quiet` followed by `docker compose exec -T nginx nginx -s reload`.
4. **Cloudflare Proxy Option**: When terminating TLS at Cloudflare (Full Strict SSL + Origin Certificate mounted at `/etc/nginx/ssl/default.crt` and `default.key`), add Cloudflare IPv4/IPv6 ranges to `TRUSTED_PROXIES` and `nginx/nginx.conf` `set_real_ip_from`, and set `FORCE_HTTPS=true`.

---

## 8. Deployment & Migration Steps (Zero-Downtime Apache -> Nginx)

1. **Back up Apache & existing configuration** (already preserved in `main-admin/deployment/apache/Dockerfile.apache.bak` and `000-default.conf.bak`):
   ```bash
   cp main-admin/.env main-admin/.env.bak.$(date +%Y%m%d%H%M%S)
   ```
2. **Prepare root `.env`**:
   ```bash
   cp .env.docker.example .env
   # Edit .env: set APP_KEY, DB_*, PLATFORM_DOMAINS, INTERNAL_PROXY_SECRET, STRIPE_*
   ```
3. **Start staging Nginx stack on alternative ports** (`HTTP_PORT=8080`, `HTTPS_PORT=8443` in `.env`) while Apache continues serving port `8000` / `80`:
   ```bash
   docker compose build --no-cache
   docker compose up -d
   ```
4. **Migrate database & sync tenant Nginx maps**:
   ```bash
   docker compose exec app php artisan migrate --force
   docker compose exec app php artisan domains:provision-ssl
   docker compose exec nginx nginx -t && docker compose exec nginx nginx -s reload
   ```
5. **Verify on staging ports (`:8080` / `:8443`)**:
   - Confirm `curl -fsS -H "Host: xyz.local" http://127.0.0.1:8080/api/portal/jobs` returns JSON for Company A.
   - Confirm `curl -fsS -H "Host: abc.local" http://127.0.0.1:8080/api/portal/jobs` returns JSON for Company B.
   - Confirm `/admin/dashboard` & `/company/dashboard` on `http://localhost:8080`.
   - Confirm queue & scheduler health (`docker compose ps`).
6. **Switch production traffic to ports `80` / `443`**:
   - Stop legacy Apache / old single-service compose containers:
     ```bash
     docker compose -f main-admin/docker-compose.yml down
     docker compose -f Frontend/docker-compose.yml down
     ```
   - Update `.env` (`HTTP_PORT=80`, `HTTPS_PORT=443`, `FORCE_HTTPS=true`, `SESSION_SECURE_COOKIE=true` once TLS is active) and run:
     ```bash
     docker compose up -d
     ```

---

## 9. Logs & Debugging

```bash
# Container status & healthchecks
docker compose ps

# Follow Nginx reverse proxy logs (shows tenant $host and upstream timings)
docker compose logs -f nginx

# Follow PHP-FPM, queue worker, scheduler, and Nuxt SSR logs
docker compose logs -f app queue scheduler frontend

# Inspect Laravel application log
docker compose exec app tail -n 100 storage/logs/laravel.log

# Validate Nginx syntax without downtime
docker compose exec nginx nginx -t

# Check scheduled tasks & failed queue jobs
docker compose exec app php artisan schedule:list
docker compose exec app php artisan queue:failed
```

---

## 10. Backup & Restore

```bash
# 1. PostgreSQL database backup
docker compose exec -T db pg_dump -U "$DB_USERNAME" -d "$DB_DATABASE" -Fc > backup_$(date +%Y%m%d).dump

# 2. Uploads & SSL certificates backup
docker run --rm -v job-portal-prod_laravel_storage:/data -v "$PWD":/backup alpine tar czf /backup/storage_$(date +%Y%m%d).tar.gz -C /data .
docker run --rm -v job-portal-prod_certbot_certs:/data -v "$PWD":/backup alpine tar czf /backup/certs_$(date +%Y%m%d).tar.gz -C /data .

# Restore PostgreSQL dump
docker compose exec -T db pg_restore -U "$DB_USERNAME" -d "$DB_DATABASE" --clean --if-exists < backup_YYYYMMDD.dump
```

---

## 11. Rollback Procedure

If an unexpected issue occurs after switching traffic from Apache to Nginx:

```bash
# 1. Stop Nginx unified stack (volumes remain intact)
docker compose down

# 2. Restore original Apache Dockerfile if needed from backup
cp main-admin/deployment/apache/Dockerfile.apache.bak main-admin/Dockerfile

# 3. Restart legacy Apache + Nuxt stack
docker compose -f main-admin/docker-compose.yml up -d --build
docker compose -f Frontend/docker-compose.yml up -d
```
