---
name: multi-tenant-erp-standards
description: >
  End-to-end backend, Docker/Nginx multi-tenant routing, security hardening,
  global candidate identity, ResumeReaderMs parsing, social auth, billing, RBAC,
  and website-builder configuration standards for demo-portal (Laravel 13 +
  PostgreSQL 15 + Redis 7 + Nginx). Use when designing migrations, services,
  controllers, API routes, Docker/Nginx rules, or feature tests in main-admin/.
---

# Demo Portal — Multi-Tenant ERP, Security & Backend Standards

Authoritative backend, multi-tenancy, infrastructure, and security guide for `main-admin/` and `nginx/`, derived directly from the active codebase (`docker-compose.yml`, `nginx/`, `main-admin/`).

---

## 1. Containers, Tooling & Environment Workflow

- **Production Stack:** Nginx 1.27 (`job-portal-nginx`), Laravel 13 PHP-FPM 8.3 (`job-portal-fpm` / `app`), Nuxt 3 SSR (`job-portal-nuxt` / `frontend`), PostgreSQL 15 (`job-portal-postgres` / `db`), Redis 7 (`job-portal-redis` / `redis`), `job-portal-queue`, `job-portal-scheduler`, plus external `ResumeReaderMs` microservice (`RESUME_PARSER_URL`).
- **Docker Compose Files:**
  - Always use root [`docker-compose.yml`](../../../docker-compose.yml) and [`docker-compose.dev.yml`](../../../docker-compose.dev.yml).
  - **Do NOT use** legacy standalone [`Frontend/docker-compose.yml`](../../../Frontend/docker-compose.yml), [`Frontend/setup.sh`](../../../Frontend/setup.sh), or [`main-admin/docker-compose.yml`](../../../main-admin/docker-compose.yml) (obsolete ports/hostnames and old `job-portal-app` container name).
- **Commands (`job-portal-fpm` container):**
  - Feature/Unit Tests: `docker exec job-portal-fpm php artisan test`
  - Migrations: `docker exec job-portal-fpm php artisan migrate --force`
  - PHP Style (`pint`): `docker exec job-portal-fpm ./vendor/bin/pint --test` (or `./vendor/bin/pint`)
  - SSL / Domain Maps: `docker exec job-portal-fpm php artisan domains:provision-ssl`
  - Repo Integrity Check: `./scripts/verify-repo-integrity.sh`
- **Database & Config Discipline:**
  - Keep migrations and queries compatible with **PostgreSQL 15** in production and **SQLite `:memory:`** in PHPUnit (`QueryHelper::likeOperator()` for `ilike` vs `like`; `SpreadsheetService` pure-PHP fallback when `ext-zip` is absent).
  - **Never call `env()` outside `main-admin/config/*.php`** (`config:cache` makes direct `env()` calls return `null` — avoid repeating `GmailImportService.php:55`).

---

## 2. Docker + Nginx Gateway & Multi-Tenant Domain Governance

1. **Same-Origin Tenant Architecture:**
   - Every tenant (`abc.com`, `xyz.local`, `jobs.companyc.com`) accesses its Nuxt portal AND `/api/*`, `/auth/*`, `/sanctum/*`, `/storage/*`, and `/company/*` on **its own domain**. Never hardcode a central API hostname in Nuxt client requests.
   - `nginx` exposes three virtual server blocks in [`nginx/conf.d/default.conf.template`](../../../nginx/conf.d/default.conf.template):
     1. Internal SSR gateway (`server_name nginx app-nginx;`) restricted to Docker/private CIDRs; injects `X-Internal-Proxy-Secret` (`set-internal-secret.conf`) when proxying Nuxt SSR calls (`NUXT_API_URL=http://nginx`).
     2. Central platform ingress (`${PLATFORM_SERVER_NAMES}`): serves Super Admin `/admin/*`, Company Dashboard `/company/*`, and `?preview_token=` preview routes via `@nuxt_preview`.
     3. White-label tenant ingress (`default_server`): enforces `$valid_host_syntax` and `$allowed_tenant_host` (`allowed-hosts.map` + `ssl-tenants.conf`), locks `$effective_portal_hostname` to verified `$host`, and serves Nuxt + Laravel same-origin locations.
2. **Domain-Resolved Tenancy (`ResolveTenant`, `CompanyResolver`, `TenantContext`):**
   - Resolve active approved company from verified hostname/domain (`ResolveTenant` middleware alias `resolve_tenant:required|optional`), cached in Redis (`tenant:host_map:{host}`, `theme_config:company:{id}:{host}`).
   - Enforce `Company` + `SubscriptionPlan` flags (`approval_status`, `is_active`, `allow_company_subdomain`, `allow_custom_domain`, `allow_subdomain_access`) and call `CompanyResolver::clearCacheForCompany()` on every domain, plan, or theme update.
3. **Token & Guard Isolation (`EnsureTokenMatchesTenant` / `tenant_token:<role>`):**
   - Sanctum tokens bind `company_id` (and `employee_profile_id`). `EnsureTokenMatchesTenant` rejects cross-tenant or wrong-persona token reuse with `403 TENANT_TOKEN_MISMATCH`.
   - Suspending/rejecting a company or candidate membership revokes/blocks tenant tokens cleanly.
4. **Scoping Rules:**
   - Every tenant-owned table includes `company_id` + composite `UNIQUE(company_id, ...)` constraints.
   - Employers see only their own jobs/applications (`employer_id`); Company Admin views their own company records (`CompanyPortalContext::company()`); Candidates see only their own profile/resumes/applications; Super Admin is restricted to central platform hosts (`/admin` returns `404` on white-label tenant server blocks).

---

## 3. Critical Security Patches & Hardening Checklists

Apply and preserve all security controls below — especially when modifying auth, file storage, Nginx/Docker configs, or Website Builder endpoints:

1. **Host Header & Central Proxy Spoofing Prevention:**
   - _Rule:_ Never trust `X-Portal-Hostname` or `?hostname=` unless the request carries a verified `X-Internal-Proxy-Secret` (`hash_equals`) or uses an explicitly scoped public config endpoint (`POST /api/company/config`).
   - _Open Risk to Harden:_ In `CompanyResolver::canUseForwardedPortalHost()`, requests whose `Host` is in `platform_hosts` currently return `true` even without `X-Internal-Proxy-Secret`, while `default.conf.template` forwards `$sanitized_portal_header` on central platform ingress. Require verified `X-Internal-Proxy-Secret` for forwarded portal headers outside unit tests, and reject/fail-fast empty or fallback `'dev-internal-proxy-secret'` / `root:root` secrets in production `docker-compose.yml`.
2. **OAuth CSRF State, Open Redirect & Token Leakage (`SocialAuthController`, `SocialAuthService`):**
   - _Mandatory Invariant:_ Because `Socialite` runs `->stateless()`, **always verify and consume `Cache::pull("oauth_state:{$nonce}")`** in `callback()` / `handleProviderCallback()` before authenticating, validate `redirect_to` against verified tenant/platform hosts (never `redirect()->away()` arbitrary user URLs), avoid putting raw Sanctum bearer tokens (`?oauth_token=...`) in redirect query params (use a one-time short-TTL exchange code), and resolve tenant via `CompanyResolver::resolveHostnameForRequest($request)` rather than raw `?hostname=` / `X-Portal-Hostname`.
3. **Private Disk Isolation for Resumes, Imports & Offer Letters (No PII on Public Disk):**
   - _Rule:_ Candidate resumes, bulk imports, Gmail attachments, exported resume PDFs/DOCX, and confidential offer letters must **ONLY** be written to `Storage::disk('local')` (`storage/app/private/...`), served through authenticated, permission-checked controller downloads (`BinaryFileResponse` with `Cache-Control: private, no-store` and `X-Content-Type-Options: nosniff`).
   - _Open Issues to Fix:_
     - Move `Storage::disk('public')` writes in `AtsWorkflowService::issueOffer()` (`offers/...`), `ResumeBuilderController::exportPdf()/exportDocx()` (`exports/...`), `ResumeImportExportService::importSingleItem()` (`resumes/imports/...`), and `GmailImportService` (`resumes/imports/...` with raw attachment filenames) to `Storage::disk('local')`.
     - Fix `PublicProfileController::show()` (`resume_download_url`): it currently passes `local`-disk `resume_file_path` through `MediaUrl::url()` (`/storage/...`), causing 404s; route public downloads via an authorized controller endpoint instead.
4. **Stored XSS Prevention on `/storage/` & SVG Uploads:**
   - Validate extensions/MIME types strictly on Gmail email attachments and logo/favicon uploads (`CompanyThemeController::uploadFavicon/uploadLogo`). Do **not** serve uploaded `.svg` or arbitrary HTML inline under Nginx `/storage/` without sanitization or `Content-Security-Policy: sandbox` + `Content-Disposition: attachment` + `X-Content-Type-Options: nosniff`.
   - Normalize/reject `..` path segments in Nuxt's SSR storage proxy (`Frontend/server/routes/storage/[...path].get.ts`).
5. **Clickjacking, Debug Routes, Cache Busting & Theme CSS Injection:**
   - **Frame Protection:** Never strip `X-Frame-Options` globally for any `?preview_token=` string in `nginx/conf.d/laravel.conf`; enforce `Content-Security-Policy: frame-ancestors 'self' <verified-platform-origin>` or validate preview routes narrowly.
   - **Security Headers:** Do not skip `SecurityHeadersMiddleware` solely on `HTTP_X_REAL_IP`. Ensure `laravel.conf` does not leave dev wildcards (`*.local`, `*.localhost`) or hardcoded domains active in production.
   - **Auth/Env Gates:** Protect `POST /api/company/config/clear-cache` with authentication or `X-Internal-Proxy-Secret`; remove/gate `GET /api/employee/debug` (`routes/employer.php`) behind local env; ensure `Sms/Phone OTP` never logs plaintext OTPs in production (`OtpService::sendPhoneOtp()`).
   - **Website Builder / Theme Input Sanitization (`CompanyThemeController`):** Enforce `theme_branding.manage_forms` on `createPreviewToken()` just like `update()`, validate nested schemas of `header_config`, `footer_config`, `registration_form_config`, `theme_page_mappings`, restrict `font_family` characters cleanly on top-level settings, reject non-color values (`bg_color`, `card_bg_color`, `text_color`, etc.) via strict hex/`rgb`/`rgba`/`transparent` allowlist instead of raw pass-through, and block `\`, `)`, quotes, and newlines in `section_image` before CSS `url("...")` interpolation. Do **not** delete saved section image files from disk before `update()` persists.

---

## 4. Global Candidate Identity, ResumeReaderMs & Privacy Sharing

1. **Global Identity & Multi-Company Membership:**
   - `employees` keeps a single canonical account globally (`employees.company_id` preserves original registration company). `company_employee` tracks per-tenant membership (`pending | approved | rejected | suspended`, approved-quota lock via `lockForUpdate()` in `CandidateMembershipService`).
   - Existing global `email` / `mobile_number` triggers ownership proof (`409` / password or Email/Phone OTP — never auto-link or disclose another tenant's name).
2. **Async ResumeReaderMs Pipeline (`ResumeDocumentService`, `ResumeReaderMsClient`, `ProcessResumeParsingJob`):**
   - Validate magic bytes + MIME + size (`RESUME_MAX_FILE_SIZE_KB`, default `5120`), compute SHA-256 checksum to deduplicate parsing, store original on `local` disk, generate private PDF derivatives, and dispatch `ProcessResumeParsingJob` (`POST /parse-cv`).
   - Persist parsed skills/education normalization (`DataNormalizationService` merge/undo rules managed by Super Admin via `NormalizationAndPrivacyController`).
3. **Social Login (`google`, `linkedin` / `linkedin-openid`):**
   - Governed hierarchically by Super Admin `PlatformSetting` flags (`social_google_enabled`, `social_linkedin_enabled`, `auth_email_password_enabled`) and Company flags (`enable_google_login`, `enable_linkedin_login`, `enable_email_password_login`). Companies cannot enable providers disabled globally.
   - New social users without an uploaded resume receive `needs_resume_onboarding: true` and must upload a resume before completing onboarding.
4. **Candidate Privacy & Cross-Tenant Resume Sharing (`CandidatePrivacyService`, `ResumeSharingService`):**
   - Modes: `private` (default), `discoverable` (`network_discoverable`), `selected_companies`. Companies control visibility opt-in defaults without overriding candidate privacy withdrawal; consent text, version, IP, user agent, and timestamp are recorded separately from Terms.
   - Other companies discover masked profiles -> request access (`ResumeAccessRequest`) -> candidate approves/rejects/revokes (`ResumeAccessPermission`) with time-bound expiry (`ProcessResumeAccessExpiryCommand`) and view-only preview vs download controls.

---

## 5. Theme Config Builder, RBAC & Marketplace Core

1. **Website Builder & Theme API (`CompanyThemeController`, `ThemeConfigBuilderService`, `ConfigController`):**
   - Manage **25 seeded `Component` slugs** (`ComponentSeeder`) across **9 active `Theme` slugs** (`ThemeSeeder`).
   - `ThemeConfigBuilderService::buildForCompany($company, $draft)` resolves effective component paths in precedence: (1) explicit `company_selected_components.theme_id`, (2) explicit `"None"` (`theme_id = null` -> `'default-theme'`), (3) inherited base theme (`company_selected_themes` / `companies.theme_id`). Supports `?theme=<slug>` override **strictly** in `local`/`development`/`testing` (stripping saved flat colors so contrasting templates render cleanly) and ephemeral cached `theme_preview:{token}` drafts.
   - Note: `ThemeConfigBuilderService` expects `hero-section` (with `hero` / `slider` compatibility) — keep component slug resolution consistent across seeders, config builder, and Nuxt.
2. **Feature-Wise RBAC & Subscription Ceilings:**
   - Guard all routes server-side via `FeatureAuthorizationService`, `CheckFeaturePermission` (`permission:<feature.action>,<guard>`), and Blade `@canFeature(...)` (`theme_branding.view`, `theme_branding.edit`, `theme_branding.manage_forms`, etc.). Company sub-packages must pass `validateSubPackageAgainstCompanyEntitlements()`.
3. **Stripe & Razorpay Billing (`StripeBillingService`, `RazorpayBillingService`, `PaymentGatewayService`, `BillingAndQuotaService`):**
   - Environment feature switches (`STRIPE_ENABLED`, `RAZORPAY_ENABLED` mapped in `config/services.php`) act as platform kill-switches alongside Super Admin `payment_gateway_configs` toggles for both **Company SaaS plans** and **Employee/Candidate subscriptions**.
   - Verified HMAC webhooks (`/api/webhooks/stripe` using `StripeBillingService::verifySignature()` failing closed on missing secret + `>300s` replay; `/api/webhooks/razorpay` using `RazorpayBillingService::verifyWebhookSignature()`), idempotent `stripe_webhook_events` / `razorpay_webhook_events` + transaction uniqueness, plus Sandbox fallback when keys are absent.
4. **Wallet Ledger, Unlocks, Jobs, Referrals & Hyperlocal:**
   - `WalletLedgerService`: pessimistic row locking (`lockForUpdate()`) across `subscription`, `purchased`, `reward`, `promotional`, and `allocated` credit buckets.
   - `ResumeSearchAndUnlockService` / `CrossCompanyRewardService`: atomic `scope_hash` single-charge unlock deduplication + reward caps.
   - `JobEngagementService`: 6 engagement models (`self_managed`, `company_assisted`, `fixed_interview_package`, `fixed_hiring_package`, `success_fee`, `referral_campaign`).
   - `portal_mode`: `corporate_erp` (English-only) vs `hyperlocal_services` / `hybrid` (bilingual `en`/`hi` + `/api/portal/services/*`, `/api/seeker/*`, `/api/provider/*`).
