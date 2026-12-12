---
name: multi-theme-layout-management
description: >
  Guidelines, component inventories, persona routing, and verification rules
  for managing, editing, adding, and updating the 9 white-label themes under
  Frontend/components/themes/ and shared components under Frontend/components/portal/.
---

# Multi-Theme Layout Management

This skill defines the standard architecture for maintaining, updating, and verifying the white-label Nuxt 3 themes and shared portal layouts in `demo-portal`.

---

## 1. Theme & Shared Component Architecture

All tenant themes live under `Frontend/components/themes/<theme-slug>/components/`.
Currently active **9 theme directories**:

1. `bold`
2. `classic`
3. `corporate-theme`
4. `creative`
5. `dark-theme`
6. `default-theme`
7. `light-theme`
8. `modern`
9. `professional`

### Shared Portal Components (`Frontend/components/portal/`)
Always reuse shared primitives instead of duplicating auth, branding, or profile logic across 9 themes:
- `PortalLogo.vue` — Renders `company.logo_url` (with styled tenant monogram/initial fallback). Never hardcode a static icon instead of the tenant logo.
- `PortalAuthControls.vue` — Role-aware login/signup buttons and authenticated user menu across Candidate, Employer, Referral, Seeker, and Provider personas, firing `POST` API logouts.
- `PortalMobileMenu.vue` — Permission-aware mobile drawer synchronized with `usePortalNavigation()`.
- `PortalSocialIcons.vue` — Dynamic tenant social links from `themeConfig`.
- `PublicCandidateProfile.vue` — Shared public `/@[username]` & `/profile/[slug]` renderer with contact-masking/privacy enforcement.

### The 11 Standard Layout Components per Theme
Every folder under `Frontend/components/themes/<theme-slug>/components/` must implement these 11 components:

1. **`header.vue`** — Top navigation bar delegating branding to `PortalLogo.vue`, auth/session controls to `PortalAuthControls.vue`, mobile drawer to `PortalMobileMenu.vue`, and links to `usePortalNavigation()`.
2. **`footer.vue`** — Corporate/tenant links from footer menu config, `PortalSocialIcons.vue`, and dynamic company copyright (no `#` dead links).
3. **`navigation.vue`** — Desktop/sidebar navigation items filtered by `portal_mode` and `usePermissions()`.
4. **`employee-login.vue`** — Candidate login view supporting `?redirect=` query params, OTP login, multi-company ownership linking prompts, and `allow_multiple_profiles_per_contact` profile selector.
5. **`employee-registration.vue`** — Candidate signup using dynamic company registration fields, Terms acceptance, and multi-company proof-of-ownership verification when an email/phone already exists globally.
6. **`employee-dashboard.vue`** — Candidate dashboard summary using real API counts, active applications, interviews, offers, saved jobs, and profile switcher.
7. **`banner-with-search-job-form.vue`** — Homepage hero section wired to real `/jobs` search query filters (`q`, `location`, `employment_type`, `work_mode`).
8. **`why-choose-us.vue`** — Configured value propositions and dynamic portal stats (never hardcoded fake `10k+` figures).
9. **`testimonial.vue`** — Dynamic testimonials from tenant component settings.
10. **`ready-to-get-started.vue`** — Persona-aware CTA routing Candidates (`/employee/register` or `/jobs`) and Employers (`/employer/register` or `/employer/jobs/create`).
11. **`featured-companies.vue`** — Live hiring companies grid linked to `/companies` and filtered `/jobs` (no static `Sample Job` placeholders).

Dynamic resolution is handled by `getThemeComponent()` in `Frontend/composables/useThemeConfig.ts` via `import.meta.glob('~/components/themes/**/*.vue')` and CSS theme variables injected in `Frontend/app.vue`.

---

## 2. Persona Separation, Routing & Language Rules

### Strict Persona Routing (Fixes Employer vs. Consultancy Admin Confusion)
Never link tenant employers in Nuxt headers or footers to Laravel Consultancy Admin (`/company/*`) routes.
- **Public & CMS Pages:** `/`, `/about`, `/contact`, `/jobs`, `/jobs/[slug]`, `/companies`, `/pricing`, `/blog`, `/blog/[slug]`, `/pages/[slug]`, `/resume-services`
- **Employee / Candidate:** `/employee/login`, `/employee/register`, `/employee/dashboard`, `/employee/profile`, `/employee/resume-builder`, `/@[username]`, `/profile/[slug]`
- **Employer / Recruiter:** `/employer/login`, `/employer/register`, `/employer/dashboard`, `/employer/profile`, `/employer/jobs`, `/employer/jobs/create`, `/employer/jobs/[id]/edit`, `/employer/candidates`, `/employer/talent-search`, `/employer/team`
- **Referral Partner:** `/referral/login`, `/referral/register`, `/referral/dashboard`, `/referral/links`, `/referral/earnings`
- **Hyperlocal Mode (`hyperlocal_services` / `hybrid` only):** `/services`, `/services/find`, `/services/reels`, `/seeker/dashboard`, `/provider/dashboard`, `/chat`

### Authentication, Permissions & Links
- Gate navigation items by `portal_mode` and `usePermissions()` (`hasFeature()`, `can()`) backed by `enabled_features[]` from `/api/company/config`.
- Always trigger logout via `POST` auth composable methods (`useEmployeeAuth`, `useEmployerAuth`, `useReferralAuth`), never `<a href=".../logout">` GET requests.
- Never leave `href="#"`, empty `@click` handlers, or unimplemented placeholder links.

### English-Only Corporate vs. Bilingual Hyperlocal Rule (CRITICAL)
- **Corporate ERP (`portal_mode === 'corporate_erp'`):** Strictly **English-only (`en`)**. Never add language switchers, locale selectors, or multilingual i18n chrome to corporate themes, registration/login forms, or headers/footers.
- **Hyperlocal Home Services (`portal_mode` is `hyperlocal_services` or `hybrid`):** Preserve English/Hindi (`en`/`hi`) support exclusively through `useHyperlocalLocale.ts` on Hyperlocal pages (`/services*`, `/seeker/dashboard`, `/provider/dashboard`).

---

## 3. Syncing Updates Across All 9 Themes

When updating shared theme structure or adding features:
1. Prefer updating shared primitives in `Frontend/components/portal/` and composables (`usePortalNavigation.ts`, `useComponentSettings.ts`, `useThemeConfig.ts`) so behavior stays centralized.
2. When markup/props inside a theme component must change, propagate consistently across **all 9 theme directories** (`bold`, `classic`, `corporate-theme`, `creative`, `dark-theme`, `default-theme`, `light-theme`, `modern`, `professional`).
3. Preserve each theme's visual identity (dark surfaces in `dark-theme`, bold typography in `bold`, refined serif/corporate spacing in `classic` & `corporate-theme`).
4. Use **Tailwind CSS utility classes only**—never introduce `<style>` or `<style scoped>` blocks.

---

## 4. Verification Checklist

After modifying theme or portal layout files, run inside `Frontend/`:
- [ ] `npm run lint` (zero ESLint errors)
- [ ] `npm run format:check` (Prettier clean)
- [ ] `./node_modules/.bin/tsc -p .nuxt/tsconfig.json --noEmit` (TypeScript clean)
- [ ] `npm run build` (Nuxt 3 SSR + Vite client/server bundle builds cleanly)
- [ ] Verify desktop + mobile responsive layouts and dark/light contrast on all modified themes.
- [ ] Run `./scripts/verify-repo-integrity.sh` from the repository root before committing.
