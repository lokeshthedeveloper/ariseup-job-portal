---
name: multi-tenant-erp-standards
description: >
  End-to-end backend & multi-tenant architecture standards for demo-portal
  (Laravel 13 + PostgreSQL 15 + Redis + Stripe + Wallet Ledger + RBAC + Queue Jobs).
  Use when designing migrations, services, controllers, API routes, billing,
  search, imports, or writing feature tests in main-admin/.
---

# Demo Portal — Multi-Tenant ERP & Marketplace Standards

Reference blueprint for the Laravel 13 backend (`main-admin/`) derived from the approved implementation plans (`implementation_plan.md`, `erp_marketplace_plan.md`).

---

## 1. Environment & Execution Workflow

- **Stack:** Laravel 13 (`main-admin/`), PostgreSQL 15, Redis queues/cache, Nuxt 3 SSR (`Frontend/`).
- **PHP Container:** Run Artisan, Composer, Pint, and PHPUnit commands inside Docker:
  - Tests: `docker exec job-portal-app php artisan test`
  - Migrations: `docker exec job-portal-app php artisan migrate --force`
  - PHP Lint/Format: `docker exec job-portal-app ./vendor/bin/pint --test` (or `./vendor/bin/pint`)
  - Security Integrity Check: `./scripts/verify-repo-integrity.sh`
- **Database Compatibility:** Keep migrations and queries compatible with **PostgreSQL 15** in production and **SQLite `:memory:`** in PHPUnit (never hardcode PgSQL-only SQL like `ilike` outside `QueryHelper::likeOperator()`, and handle `ext-zip` absence using pure-PHP `SpreadsheetService`).

---

## 2. Multi-Tenant Security & Domain Governance

1. **Domain-Resolved Tenancy (Never Trust Frontend `company_id`):**
   - Resolve the tenant in `ResolveTenant` + `CompanyResolver` from the verified HTTP host / `X-Portal-Hostname` header, cached cleanly in Redis and bound to `TenantContext`.
   - `Company` and `SubscriptionPlan` support `allow_company_subdomain` and `allow_custom_domain` (default `true`), plus `allow_subdomain_access`, `allow_company_admin_portal`, `allow_sub_admin_management`, and `max_sub_admins`. Clear `CompanyResolver` cache whenever domain or portal settings change.
2. **Token & Guard Isolation:**
   - Sanctum tokens bind `company_id` (and `employee_profile_id` when multi-profile is active). `EnsureTokenMatchesTenant` rejects cross-domain token use with `403`.
   - Suspending/rejecting a company or candidate membership revokes scoped tokens cleanly and blocks tenant access.
3. **Scoping Rules:**
   - Every tenant-owned table includes `company_id` + composite `UNIQUE(company_id, ...)` constraints.
   - Employers see **only their own jobs and applications** (`employer_id`); Company Admin views **all employers, jobs, candidates, and applications** of their own company; Candidates see **only their own profile & applications**; Super Admin views platform monitoring subject to Admin permissions.

---

## 3. Global Candidate Identity & Multi-Company Membership

- `employees` keeps a single canonical account globally (`employees.company_id` preserves the **original** registration company and must never be overwritten).
- `company_employee` tracks tenant membership with lifecycle `status`: `pending | approved | rejected | suspended`, `approved_by`, `approved_at`, `joined_at`, and unique constraints scoped per tenant/profile.
- **Proof-of-Ownership Gate:** If an account already exists globally by `email` or `mobile_number`, NEVER auto-link without verifying existing password or Email/Phone OTP, and never expose another tenant's company name.
- **Approval Quota Lock:** When approval is required, deduct approved-candidate quota inside a DB transaction (`lockForUpdate()` via `CandidateMembershipService`), preventing concurrent approvals from exceeding plan limits.

---

## 4. Feature-Wise RBAC & Subscription Ceilings

- All platform, company, employer, and referral actions must be protected server-side via `FeatureAuthorizationService`, `CheckFeaturePermission` (`permission:<feature.action>,<guard>`), and Blade `@canFeature(...)`.
- Super Admin configures platform `Admin` roles, `Company` default role templates, and per-company `CompanyFeatureOverride` entitlements.
- Company Admin manages `company_users` staff accounts, company roles, and Employer/Referral portal permissions—strictly bounded by the company's active subscription plan + Super Admin feature ceiling.
- Never allow company sub-packages (`owner_company_id`) to exceed entitlements granted by the parent Super Admin subscription (`validateSubPackageAgainstCompanyEntitlements()`).

---

## 5. Stripe Gateway, Wallets, Marketplace & Jobs Architecture

1. **Billing & Stripe Payment Gateway (`BillingAndQuotaService`, `StripeBillingService`, `PaymentGatewayService`):**
   - `PaymentGatewayService` reads encrypted `PaymentGatewayConfig` DB settings with `.env` (`STRIPE_KEY`, `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET`) fallback.
   - When `STRIPE_SECRET` (`sk_test_...` or `sk_live_...`) is configured, **Activate** and **Switch Plan** redirect straight to `checkout.stripe.com`, verify returns on `/company/subscription/gateway/{token}/verify` (supporting localhost without webhook forwarding), and process `/api/webhooks/stripe` idempotently (`stripe_webhook_events`, `Transaction` uniqueness check).
   - When keys are not set yet, built-in Sandbox mode activates/switches plans idempotently with tax calculation, invoice PDFs (`DocumentExportService`), and credit grants.
2. **Double-Entry Wallet & Credit Ledger (`WalletLedgerService`):**
   - Never mutate wallet balances via naive column increments/decrements without row locking (`lockForUpdate()`).
   - Separate credit buckets cleanly (`subscription`, `purchased`, `reward`, `promotional`, `allocated`), prevent negative balances, preserve full transaction ledger on expiry (`credits:process-expiry`), and separate company-allocated credits from self-purchased recruiter credits.
3. **Resume Search, Unlocks & Cross-Company Rewards:**
   - Enforce candidate privacy (`private | network_discoverable | contact_restricted | network_allowed`) alongside company sharing policy (company opt-in must not override candidate consent withdrawal).
   - `ResumeSearchAndUnlockService` deduplicates unlocks atomically via `scope_hash` (company / recruiter / job uniqueness) so repeat contact/resume views never double-charge.
   - `CrossCompanyRewardService` issues source-company credits and retains platform share only on valid cross-company unlocks (never on self-access), respecting monthly caps and overrides.
4. **Unified Job Posting & 6 Recruitment Engagement Models:**
   - Extend unified `job_postings` (`JobPostingService`, `JobSearchService`) via `JobEngagementService` (`self_managed`, `company_assisted`, `fixed_interview_package`, `fixed_hiring_package`, `success_fee`, `referral_campaign`) with configurable interview counting/cancellation rules, milestones, and campaign budgets.
5. **Referral Marketplace & Queue Jobs:**
   - Enforce partner subscription plans, KYC verification, active job/submission caps, campaign budget locks, attribution expiry/reattribution, duplicate submission detection, and early-exit clawbacks cleanly.
   - Run Gmail imports, CSV/XLSX imports (`SpreadsheetService`), bulk exports (3-tier permission & masking), and broadcasts via queued background jobs with idempotency batch IDs.
6. **Hyperlocal Bilingual Mode:**
   - Corporate portal stays English-only; Hyperlocal routes (`/api/hyperlocal/*`) activate only when tenant `portal_mode` is `hyperlocal_services` or `hybrid`.
