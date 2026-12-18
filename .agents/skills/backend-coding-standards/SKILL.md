---
name: backend-coding-standards
description: >
  PHP 8.3 & Laravel 13 coding standards, style/Pint rules, FormRequest validation,
  Service/Controller/Model layering, BelongsToCompany/HasFeatureRoles traits,
  database migrations, JSON response contracts, PHPUnit Feature tests, and
  code-synchronization checklist for main-admin/. Use when writing, refactoring,
  or reviewing any PHP/Laravel code in main-admin/.
---

# Demo Portal — Backend Coding Standards (`main-admin/`)

Day-to-day PHP 8.3 & Laravel 13 engineering standards, security hygiene, and code-synchronization rules for `main-admin/`. _(For full domain & Nginx infrastructure rules, pair with `multi-tenant-erp-standards`.)_

---

## 1. Formatting, Editor & Static Rules

- **PHP Style (`main-admin/pint.json`):** `preset: "laravel"`. Format and verify cleanly before finishing:
  - Check: `docker exec job-portal-fpm ./vendor/bin/pint --test` (or `composer lint` / `composer lint:dirty`)
  - Fix: `docker exec job-portal-fpm ./vendor/bin/pint` (or `composer format`)
- **Editor Conventions (`.editorconfig`):** UTF-8, LF line endings, 4-space indentation for PHP/JSON/JS (2-space for YAML), trailing newline required, trim trailing whitespace.
- **No Debug & Direct Env Leaks:**
  - **Never** leave `dd()`, `dump()`, `var_dump()`, `ray()`, debug routes (`GET /api/*/debug`), or commented-out credentials in committed PHP files.
  - **Never** call `env()` outside `main-admin/config/*.php` — always map environment variables in `config/*.php` and read via `config('...')` so `php artisan config:cache` works reliably.
  - **Never** log plaintext secrets, OAuth tokens, passwords, or OTP verification codes (`Log::info` must exclude sensitive values).

---

## 2. Folder Structure & File Placement (`main-admin/`)

Keep every file inside its designated role, persona, or shared folder:

```text
main-admin/
├── app/
│   ├── Console/Commands/                  # Scheduled cron/CLI jobs (credit, subscription, resume expiry, SSL sync)
│   ├── Exceptions/                        # Domain exceptions (QuotaExceededException, ResumeParserException)
│   ├── Helpers/                           # Pure helper functions (SlugHelper)
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/                     # Super Admin web portal controllers (+ Admin/Theme/)
│   │   │   ├── Frontend/                  # Company Admin web portal controllers (Company*Controller)
│   │   │   ├── Auth/                      # Shared OAuth redirect/callback controllers (SocialAuthController)
│   │   │   └── Api/                       # JSON APIs grouped strictly by persona / module:
│   │   │       ├── Admin/                 # Super Admin APIs (NormalizationAndPrivacyController)
│   │   │       ├── Company/               # Company tenant config & discovery APIs
│   │   │       ├── Employee/              # Candidate APIs (Auth, Profile, Application, Dashboard, ResumeBuilder, SavedJobAndAlert)
│   │   │       ├── Candidate/             # Cross-tenant candidate sharing & privacy APIs (ResumeSharingController)
│   │   │       ├── Employer/              # Employer / recruiter APIs (Auth, Ats, JobPosting, ResumeSearch, ImportExport, Wallet, Team)
│   │   │       ├── Portal/                # Common white-label public APIs (Job, Content, PublicProfile, Hyperlocal)
│   │   │       ├── Master/                # Shared master-data APIs (Country, State, City, Skill, Education, etc.)
│   │   │       ├── Referral/              # Referral partner APIs (AuthController, PartnerController)
│   │   │       ├── Provider/              # Hyperlocal service provider APIs
│   │   │       └── Seeker/                # Hyperlocal service seeker APIs
│   │   ├── Middleware/                    # Tenant, guard, RBAC & security headers
│   │   └── Requests/                      # Typed FormRequest validators (Store*Request, Update*Request)
│   ├── Jobs/                              # Redis queue jobs (ProcessResumeParsingJob, ImportGmailResumesJob, etc.)
│   ├── Models/                            # Eloquent models
│   ├── Notifications/                     # Mail / database notification classes
│   ├── Providers/                         # Laravel service providers
│   ├── Services/                          # ALL business logic & external clients (*Service.php, ResumeReaderMsClient, CompanyPortalContext)
│   └── Support/                           # Common infra utilities (CompanyResolver, TenantContext, MediaUrl, QueryHelper)
│       └── Traits/                        # Common model traits (BelongsToCompany, HasFeatureRoles)
├── database/{factories,migrations,seeders}/
├── resources/
│   ├── js/
│   │   ├── components/
│   │   │   ├── company/theme/             # Company Website Builder & Theme Vite widgets
│   │   │   └── rbac/                      # Common RBAC matrix widgets (RolePermissionMatrix.vue)
│   │   └── utils/api.js                   # Shared Axios CSRF client
│   └── views/
│       ├── admin/<module>/                # Super Admin Blade views per module
│       ├── company/<module>/              # Company Admin Blade views per module
│       ├── frontend/                      # Central Laravel public Blade views
│       └── {includes,layouts,emails}/     # Common Blade layouts, partials & mail views
├── routes/                                # Persona-split route files: admin.php, company.php, employer.php, master.php, api.php, web.php, console.php
└── tests/{Feature,Unit}/                  # PHPUnit regression test suites
```

- **Strict Placement Rules:**
  - **Employee / Candidate:** API controllers in `Controllers/Api/Employee/` (or `Api/Candidate/` for sharing); never mix candidate endpoints into `Employer/`.
  - **Employer / Recruiter:** API controllers in `Controllers/Api/Employer/` (Note: `routes/employer.php` mounts `employee`, `candidate`, `employer`, `referral`, `seeker`, and `provider` prefixes — keep each route strictly inside its own persona prefix group).
  - **Company Admin Portal:** Web controllers in `Controllers/Frontend/Company*`, Blade views in `resources/views/company/<module>/`, routes in `routes/company.php`, Vite widgets in `resources/js/components/company/`, Company APIs in `Controllers/Api/Company/`.
  - **Super Admin Portal:** Web controllers in `Controllers/Admin/`, Blade views in `resources/views/admin/<module>/`, routes in `routes/admin.php`, Admin APIs in `Controllers/Api/Admin/`.
  - **Services:** Place **all** domain, locking, payment, parsing, and sharing logic in `app/Services/` (one focused service per domain); never embed business logic directly in controllers or views.
  - **Common / Shared:** Cross-persona controllers live in `Controllers/Api/{Portal,Master,ChatController,StripeWebhookController,RazorpayWebhookController}` and `Controllers/Auth/`; shared utilities, traits, helpers, and models live in `app/Support/`, `app/Helpers/`, `app/Exceptions/`, and `app/Models/`.

---

## 3. Layer Architecture & Class Conventions

Keep code strictly separated across layers inside `main-admin/app/`:

1. **Controllers (`app/Http/Controllers/{Api,Frontend,Admin,Auth}/`):**
   - Keep controllers thin: resolve tenant/actor (`$this->tenantContext->company()` or `CompanyPortalContext::company()`), validate inputs (`FormRequest` or `$request->validate()`), delegate business logic to injected `readonly` Services, and return JSON (`JsonResponse`) or View/Redirect responses.
   - Inject dependencies via `private readonly` constructor property promotion (`public function __construct(...) {}`).
2. **Requests & Validation (`app/Http/Requests/` & Controller validators):**
   - Prefer typed `FormRequest` classes (`Store*Request`, `Update*Request`) for complex CRUD resources.
   - Always validate array payloads **explicitly** with nested key/type rules — never store unvalidated nested JSON arrays (`header_config`, `footer_config`, settings) directly to DB.
   - Validate uploaded files by MIME/extension AND magic-byte inspection (`ResumeDocumentService::validateUploadedFile()`), avoiding dangerous inline formats (`.svg`, `.html`) on public disks.
3. **Services (`app/Services/`):**
   - Hold all transactional, cross-model, locking, external API (`ResumeReaderMsClient`, `StripeBillingService`, `RazorpayBillingService`), and notification logic.
   - Wrap multi-step state mutations in `DB::transaction(function () { ... })` and acquire pessimistic row locks (`lockForUpdate()`) on quota, billing, ledger, and counter updates.
4. **Models & Traits (`app/Models/`, `app/Support/Traits/`):**
   - Apply `BelongsToCompany` on tenant-scoped models so global scope `company_tenant` filters by active `TenantContext` automatically; bypass deliberately only with `->withoutGlobalScope('company_tenant')` (`scopeWithoutCompanyScope()` / `scopeForCompany($companyId)`) in verified global/shared queries.
   - Apply `HasFeatureRoles` (`assignRoles`, `getRolePermissionKeys`, `hasPermissionKey`) for scoped RBAC.
   - Always declare `$fillable` (never `$guarded = []` on user-mutable models) and explicit `$casts` / `casts()` methods.
   - Use `protected $hidden` for password hashes, OTPs, and OAuth tokens on serialized models.
5. **Async Jobs & Commands (`app/Jobs/`, `app/Console/Commands/`):**
   - Offload heavy parsing (`ProcessResumeParsingJob`), Gmail sync (`ImportGmailResumesJob`), batch imports/exports, and broadcasts cleanly to Redis queues with explicit retry counts, idempotent batch IDs, and deterministic error logging.

---

## 4. Database, Query & Storage Coding Rules

1. **PostgreSQL 15 + SQLite `:memory:` Portability:**
   - Migrations and query builders must work identically on PostgreSQL 15 (prod) and SQLite `:memory:` (`phpunit.xml`).
   - Use `QueryHelper::likeOperator()` instead of hardcoding `ILIKE` vs `LIKE`.
   - Use `QueryBuilder` parameter bindings exclusively (`where`, `whereIn`, `whereRaw('...', [$param])`); **never** interpolate raw request strings inside SQL.
   - Make schema migrations additive and reversible (no destructive drops/truncates on populated tables; guard column checks when altering existing tables).
2. **Private vs Public Disk Rule (Strict Separation):**
   - **`Storage::disk('local')` (Private):** Resumes, parsed artifacts, bulk/Gmail imports, exported PDF/DOCX documents, backups, and offer letters — serve strictly via authenticated controller downloads (`BinaryFileResponse` with `Cache-Control: private, no-store` and `X-Content-Type-Options: nosniff`).
   - **`Storage::disk('public')` (Public Web Assets Only):** Approved tenant logos, favicons (`png/ico/webp` preferred; sanitize or disallow inline scriptable `svg`), hero banners, and public blog/page images served via `MediaUrl::url()`.
3. **Cache Invalidation Discipline:**
   - Every mutation to company domains, plans, features, or theme settings must invalidate Redis keys cleanly via `CompanyResolver::clearCacheForCompany()` (or `Cache::forget(...)`).

---

## 5. API Contracts, Security & Testing Standards

1. **Consistent JSON Envelope:**
   ```php
   return response()->json([
       'success' => true, // or false
       'error_code' => 'OPTIONAL_MACHINE_CODE',
       'message' => 'Human-readable status message.',
       'data' => $payload,
   ], $statusCode);
   ```
2. **Middleware & Authorization:**
   - Mount explicit middleware groups on every route (`resolve_tenant:required`, `auth:sanctum`, `tenant_token:<employee|employer|referral>`, `permission:<feature.action>,<guard>`, `admin`, `is_company`, `company.verified`).
   - Re-verify record ownership (`company_id`, `employee_id`, `employer_id`) inside controllers/services even behind Sanctum middleware (prevent IDORs).
   - Keep `bootstrap/app.php` CSRF exclusions minimal, inspect webhooks with HMAC verification (`StripeBillingService::verifySignature()`, `RazorpayBillingService::verifyWebhookSignature()`), validate `oauth_state:{nonce}` when `Socialite->stateless()` is used, and whitelist any OAuth `redirect_to` domain.
3. **PHPUnit Testing (`main-admin/tests/Feature/`):**
   - Use `RefreshDatabase` with `:memory:` SQLite config (`phpunit.xml`).
   - Every bug fix or feature change requires regression coverage in `tests/Feature/` verifying both happy path AND tenant isolation / RBAC denial / validation edge cases.

---

## 6. Keeping Backend Code, Contracts & Skills Up to Date

Whenever you modify Laravel backend code, complete this sync pass before finishing:

1. **API / Schema / Validation Sync:** If you add or rename DB columns, routes, permissions, or component slugs:
   - Update Model `$fillable` / `$casts`, `FormRequest` rules, Seeders (`ComponentSeeder`, `ThemeSeeder`, `FeatureSeeder`), `ThemeConfigBuilderService`, AND mirror contract changes in `Frontend/types/*` and `themeSchemaConfig.js`.
2. **Dead Code & Drift Check:** Remove unused controllers, stale `docker-compose` / sample scripts, commented blocks, and obsolete endpoints rather than leaving parallel legacy code paths.
3. **Update `.agents/skills/` When Patterns Change:** If a new service architecture, security invariant, middleware, or queue pipeline is introduced, update `multi-tenant-erp-standards` or `backend-coding-standards` in the same change.
4. **Run Backend Gate:**
   ```bash
   docker exec job-portal-fpm ./vendor/bin/pint --test
   docker exec job-portal-fpm php artisan test
   ./scripts/verify-repo-integrity.sh
   ```
