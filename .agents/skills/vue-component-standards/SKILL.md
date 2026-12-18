---
name: vue-component-standards
description: >
  Coding, typing, styling, multi-theme resolution, Website Builder widgets,
  data-fetching, RBAC, security, and linting standards for Vue 3 components
  across both surfaces in demo-portal: (1) Frontend/ Nuxt 3 SSR + TypeScript
  white-label portal, and (2) main-admin/resources/js/ Admin/Company Vite
  Vue 3 widgets (ThemeSelection.vue, WebsiteBuilder.vue,
  ComponentStyleControls.vue, RolePermissionMatrix.vue).
---

# Demo Portal — Vue 3 & Nuxt 3 Component Standards

`demo-portal` maintains two distinct Vue 3 surfaces. Apply universal security and formatting rules across both, and strictly follow the surface-specific transport, builder, theme-resolution, and SSR conventions below.

---

## 1. Universal Rules (Both `Frontend/` & `main-admin/resources/js/`)

1. **Component Ordering:** Place `<template>` first, `<script setup>` (or `<script setup lang="ts">` in Nuxt) second. Keep components focused; extract reusable panels cleanly instead of 1,500-line monoliths.
2. **Styling:** **Never** add `<style>` or `<style scoped>` blocks. Use Tailwind CSS utility classes + CSS custom properties (`--color-primary-*`, `--portal-font-*`, `.section-width-*`, `.section-boxed-frame`).
3. **Forms, Reactive State & Modals:**
   - Bind forms with `@submit.prevent="handler"`.
   - Prefix local mutable copies of props with `internal*` and snapshot cleanly (`takeSnapshot()` / `hasUnsavedChanges`) when supporting Revert/Discard flows.
   - Always render explicit loading (`disabled`, spinner), empty, error, and success states.
4. **Security & Code Hygiene (CRITICAL):**
   - **Never** use `v-html`, `eval()`, `new Function()`, or unescaped CSS `url(...)` / `<style>` string interpolation from user/tenant settings.
   - **Never** leave `overflow: hidden` on layout headers, navbars, or sticky ancestors (clips dropdowns and breaks `position: sticky`).
   - Validate exact `event.origin` and `event.source` on every `window.addEventListener('message', ...)` listener and never pass `'*'` as `postMessage` `targetOrigin`.
   - Keep both workspaces clean of unused imports/arguments/components and ESLint warnings.

---

## 2. Admin / Company Vite Widgets (`main-admin/resources/js/components/`)

Reference modules: `company/theme/WebsiteBuilder.vue`, `company/theme/ThemeSelection.vue`, `company/theme/ComponentStyleControls.vue`, `company/theme/useThemeBuilderState.js`, `company/theme/themeSchemaConfig.js`, and `rbac/RolePermissionMatrix.vue`.

- **Script & State Architecture:**
  - Use `<script setup>` with shared props/constants (`THEME_BUILDER_PROPS`) and shared state composables (`useThemeBuilderState`) when extending both `ThemeSelection.vue` (settings view) and `WebsiteBuilder.vue` (split-screen real-time builder).
  - Register components in `main-admin/resources/js/app.js` using consistent PascalCase / component naming discipline, follow `vue/attributes-order`, and avoid `required: true` alongside `default` on optional props (`RolePermissionMatrix.vue`).
- **HTTP Client & Mutations:**
  - Always import the centralized CSRF-aware Axios instance from `../../../utils/api` (`resources/js/utils/api.js`).
  - Wrap all `POST`, `PUT`, `DELETE` calls in TanStack Vue Query `useMutation` (`isPending`, `isSuccess`, `isError`, `error`, `reset()`). Never bypass `api` with raw `fetch`.
- **Builder Schema & File Lifecycles:**
  - Define component schemas, structural controls, inner card controls, typography/border fields, and page routes once in `themeSchemaConfig.js` — never hardcode duplicate option lists inside multiple Vue files.
  - Only push preview drafts via structured config objects matching `ThemeConfigBuilderService` expectations (`DEMO_PORTAL_THEME_PREVIEW`), and avoid destructive disk deletion on upload/clear prior to `Save Changes` (`put /company/theme`) so `confirmRevert` never points to a deleted `404` URL.
- **Dev / Build Workflow:** Use `npm run dev` (via `docker-compose.dev.yml` `laravel-vite` or local `composer dev`); verify `npm run lint`, `npm run format:check`, and `npm run build` before finishing.

---

## 3. White-Label Tenant Nuxt 3 Portal (`Frontend/`)

Reference modules: `Frontend/utils/api.ts`, `Frontend/utils/themeTokens.ts`, `Frontend/utils/themePatterns.ts`, `Frontend/composables/*`, `Frontend/components/portal/*`, `Frontend/components/website/*`, `Frontend/layouts/theme.vue`, `Frontend/types/theme.ts`.

### Script, Typing & SSR Safety

- Always use `<script setup lang="ts">`, typed `defineProps<Props>()` / `withDefaults()`, and interfaces from `Frontend/types/`.
- Keep composables & plugins SSR-safe: store shared state in `useState` / Pinia (`stores/theme.ts`, `stores/auth.ts`), guard `window`/`document`/`ResizeObserver`/`localStorage` with `import.meta.client` or `onMounted`, and clean up every listener/observer in `onBeforeUnmount`.
- Avoid FOUC / hydration mismatch on page reload (`features.inlineStyles: true` in `nuxt.config.ts`).

### Multi-Theme, Multi-Layout & Card Rendering Rules

- **Theme-Aware Shared Sections:** Use `useResolvedSectionTheme(slug, defaults)` (`composables/useResolvedSectionTheme.ts`) for shared public/portal sections (`website/*.vue`), and `useComponentSettings(slug, defaults)` for per-theme `themes/<slug>/components/*.vue`.
- **Responsive Section Widths:** Always apply `sectionFrameClass` on the root `<section>` and `containerClass` on inner layout wrappers (`section-width-full|fluid|wide|boxed|standard|contained|narrow|compact`).
- **Inner Card & Contrast Safety:**
  - Use `cardSurfaceStyle`, `cardFrameClass`, `cardVariantOverrideClass`, and `getShowcaseCardClass()`.
  - Always select dark vs light inner card text using `heroCardIsDark` (never infer card text color solely from `bannerAppearance.isDarkSurface`).
  - Clear Tailwind `bg-gradient-to-*` (`background-image`) when a user switches `card_style` or chooses `card_layout === 'open'`, and hide inner `<PortalHeroPatternLayer>` in `open` mode.
  - Strip `'transparent'` before passing `bgColor` into `buildHomeBannerAppearance()`.
- **Separate Workspace Headers (`WorkspaceHeader.vue`):** Authenticated Employee (`/employee/*`) and Employer (`/employer/*`) routes switch from public `header`/`navigation`/`sidebar` chrome to top persona workspace headers (`EmployeePortalHeader.vue`, `EmployerPortalHeader.vue`) driven by `useWorkspaceNavigation.ts` while inheriting the dashboard theme profile (`employee-dashboard` / `employer-dashboard`).

### Same-Origin Tenant-Aware Transport (`~/utils/api.ts`)

- **NEVER** hardcode central API hostnames or call raw `fetch('http://localhost:8000/...')`.
- Always use helpers from `Frontend/utils/api.ts`:
  - `portalFetch<T>()` — standard JSON API calls with `X-Portal-Hostname` (`getCurrentHostname()`), `X-Internal-Proxy-Secret` on SSR (`import.meta.server`), `Authorization: Bearer <token>`, and `credentials: 'same-origin'`.
  - `portalBlobFetch()` — authenticated PDF/DOCX/ICS blob downloads (never direct `/storage/` links for private candidate documents).
  - `uploadWithProgress()` — resumable upload UI with progress callbacks.
  - `getSocialAuthUrl()` — social OAuth redirects preserving tenant hostname.
- **Security Note on `preview_host` & Preview Tokens:** Restrict client-side `?preview_host=` overrides (`getCurrentHostname`) strictly to active validated preview sessions, and handle expired `preview_token` responses (`PREVIEW_EXPIRED`) visibly instead of silently showing the live published portal.

### RBAC & Domain Feature Rules

- Gate UI links/actions via `usePermissions()` (`hasFeature()`, `can()`) and Nuxt middleware (`Frontend/middleware/permission.ts`, `employee-auth.ts`, `employer-auth.ts`, `referral-auth.ts`). Treat frontend guards as UX only — Laravel backend RBAC & `EnsureTokenMatchesTenant` remain authoritative.
- **Candidate Onboarding, Privacy & Resume Flow (`employee/login.vue`, `employee/register.vue`, `employee/profile.vue`, `employee/resume-builder.vue`, `employee/resume-sharing.vue`, `employee/onboarding-resume.vue`):**
  - Handle `409` ownership verification cleanly (password / Email or Phone OTP) without leaking other tenants' names.
  - Support `SocialAuthButtons.vue` + `/employee/oauth-callback` (`needs_resume_onboarding` -> mandatory resume upload).
  - Use `ProfileCareerSections.vue`, `CandidateProfileHeroCard.vue`, `CandidateQuickLinksRail.vue`, `ResumeUploadField.vue`, `ResumePaperPreview.vue`, and `ResumeSharingPanels.vue` with `private | discoverable | selected_companies` privacy selectors + separate consent records (`PortalPrivacyPolicyContent.vue`).
- **Employer ATS, Talent Search & Unified Jobs (`employer/*`, `jobs/[slug].vue`):** Support 6 engagement models, masked-before-unlock Network Search vs Internal Search, atomic single-charge unlocks, ATS pipeline stages/offers/interviews, and multi-channel candidate imports.
- **Corporate English-Only vs Hyperlocal Bilingual:** Keep `corporate_erp` strictly English-only; mount `useHyperlocalLocale()` (`en`/`hi`) only on `/services*`, `/seeker/dashboard`, `/provider/dashboard` when `portal_mode` is `hyperlocal_services` or `hybrid`.

---

## 4. Verification Commands

- **Frontend (`Frontend/`):**
  ```bash
  npm --prefix Frontend run lint
  npm --prefix Frontend run format:check
  cd Frontend && ./node_modules/.bin/tsc --noEmit
  npm --prefix Frontend run build
  ```
- **Admin Vite JS/Vue (`main-admin/`):**
  ```bash
  npm --prefix main-admin run lint
  npm --prefix main-admin run format:check
  npm --prefix main-admin run build
  ```
- **Repo Integrity:**
  ```bash
  ./scripts/verify-repo-integrity.sh
  ```
