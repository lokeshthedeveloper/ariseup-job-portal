---
name: frontend-coding-standards
description: >
  TypeScript, Nuxt 3 SSR, Pinia, Vue 3, Vite, ESLint, Prettier, Tailwind CSS,
  tenant API helpers, security, and schema-synchronization coding standards for
  Frontend/ and main-admin/resources/js/. Use when authoring, refactoring,
  linting, or reviewing any TypeScript, JavaScript, Pinia, composable, plugin,
  page, or stylesheet file.
---

# Demo Portal — Frontend Coding Standards (`Frontend/` & `main-admin/resources/js/`)

Day-to-day code quality, type safety, formatting, SSR/security hygiene, and synchronization rules across both frontend surfaces (`Frontend/` Nuxt 3 + TypeScript and `main-admin/resources/js/` Vite + Vue 3 + TanStack Vue Query). _(Pair with `vue-component-standards` and `multi-theme-layout-management` for UI/layout structure details.)_

---

## 1. ESLint, Prettier & TypeScript Rules (Enforced Configs)

Both packages share identical Prettier rules (`.prettierrc.json`) and ESLint 10 flat configs (`eslint.config.mjs`):

- **Formatting (`.prettierrc.json`):** `semi: true`, `singleQuote: true`, `tabWidth: 2`, `trailingComma: "all"`, `printWidth: 100`, `endOfLine: "lf"`, `vueIndentScriptAndStyle: false`. Always format with `npm run format` / check with `npm run format:check`.
- **Forbidden Constructs (ESLint Errors):**
  - No `<style>` or `<style scoped>` blocks in `.vue` files (`vue/no-restricted-block`) — use Tailwind CSS utilities & global CSS variables (`Frontend/assets/css/main.css`).
  - Block order strictly `<template>` -> `<script>` (`vue/block-order`).
  - No `eval()` or implied `eval` (`no-eval`, `no-implied-eval`).
- **Warnings to Eliminate Cleanly:**
  - Zero unused imports, props, variables, or function arguments (`@typescript-eslint/no-unused-vars` / `no-unused-vars`; prefix intentionally ignored args with `_`, never leave stale params like unused `nuxtApp`).
  - Zero raw `v-html` warnings (`vue/no-v-html`) unless strictly sanitized trusted HTML.
  - Follow `vue/attributes-order` cleanly, name registered Vite components consistently (`app.js`), and never mark props `required: true` with a `default` value.
- **Strict TypeScript (`Frontend/tsconfig.json`):**
  - `strict: true`, `isolatedModules: true`, `verbatimModuleSyntax: true` (always use `import type { ... }` for type-only imports!).
  - Define shared API/theme contracts cleanly in `Frontend/types/` (`Frontend/types/theme.ts`, `ComponentSettings`, `SectionWidthPreset`, `ThemeConfig`). Avoid spreading untyped `any` across new composables when interfaces exist.

---

## 2. Folder Structure & File Placement (`Frontend/` & `main-admin/resources/js/`)

Place every page, widget, composable, type, and shared primitive inside its designated persona or common directory:

```text
Frontend/                                  # White-Label Tenant Nuxt 3 + TypeScript SSR Portal
├── app.vue & layouts/theme.vue            # Root head/CSS injection & global persona/theme shell
├── assets/css/main.css                    # Global Tailwind layers, .section-width-* & animations
├── components/
│   ├── themes/<theme-slug>/components/    # 13 per-theme component templates (across all 9 theme folders)
│   ├── portal/                            # Shared persona/portal modules (PortalLogo, WorkspaceHeader, EmployeePortalHeader, EmployerPortalHeader, EmployeeDashboardShell, ...)
│   │   ├── profile/                       # Employee/Candidate profile sub-sections
│   │   ├── resume/                        # Employee/Candidate resume builder panels
│   │   └── sharing/                       # Employee/Candidate resume sharing & consent panels
│   ├── employer/                          # Employer-specific widgets (JobForm, EmployerJobsTableWidget, EmployerWorkspaceCards)
│   ├── website/                           # Shared theme-aware public & shell modules (*Section.vue, EmployerAuthShell, EmployerDashboardShell, PortalWorkspaceShell)
│   │   └── shared/                        # Common website primitives (HeroSearchForm, PortalHeroPatternLayer, SectionMediaSlot, ThemeButton, ThemeBreadcrumb, ...)
│   └── ui/                                # Common SaaS UI primitives (ThemeDataTable, ThemeModal, ThemeStatsGrid, ThemeTrendChart, ThemeDonutChart, ThemeFileDropzone, ...)
├── composables/                           # Shared state & domain composables (useComponentSettings, useResolvedSectionTheme, useThemeConfig, useEmployeeAuth, useEmployerAuth, ...)
├── middleware/                            # Persona & RBAC route guards (employee-auth, employer-auth, referral-auth, permission)
├── pages/                                 # File-based Nuxt routes grouped by persona & public site:
│   ├── employee/                          # Candidate pages (login, register, dashboard, profile, resume-builder, resume-sharing, subscription, onboarding-resume, oauth-callback)
│   ├── employer/                          # Employer pages (login, register, dashboard, profile, candidates, talent-search, team, jobs/)
│   ├── referral/                          # Referral partner pages (login, register, dashboard, links, earnings)
│   ├── {seeker,provider,services}/        # Hyperlocal service pages & dashboards
│   └── {index,jobs,companies,blog,...}    # Public portal pages, CMS /pages/[slug], /@[username], /profile/[slug], /chat
├── plugins/sync-theme-store.ts            # SSR-to-Pinia hydration sync
├── server/                                # Nitro server plugins & internal routes (routes/storage/[...path].get.ts)
├── stores/{auth.ts,theme.ts}              # Pinia stores
├── types/theme.ts                         # TypeScript interfaces
└── utils/                                 # Transport & design helpers (api.ts, palette.ts, themeTokens.ts, themePatterns.ts)

main-admin/resources/js/                   # Company & Super Admin Vite Vue 3 Surface
├── app.js & utils/api.js                  # Widget registration & shared Axios CSRF client
└── components/
    ├── company/theme/                     # Company Website Builder & Theme Selection widgets
    └── rbac/                              # Shared RBAC UI widgets (RolePermissionMatrix.vue)
```

- **Strict Placement Rules:**
  - **Employee / Candidate:** Pages in `Frontend/pages/employee/`, profile/resume/sharing panels in `Frontend/components/portal/{profile,resume,sharing}/`, auth/guard in `useEmployeeAuth.ts` & `middleware/employee-auth.ts`.
  - **Employer / Recruiter:** Pages in `Frontend/pages/employer/`, recruiter widgets in `Frontend/components/employer/`, shells in `Frontend/components/website/Employer*Shell.vue`, auth/guard in `useEmployerAuth.ts` & `middleware/employer-auth.ts`.
  - **Company Portal & Super Admin UI:** Belongs in `main-admin/resources/js/components/company/` (and `resources/views/company/`) or `main-admin/resources/views/admin/` — never place `/company` or `/admin` dashboards inside Nuxt `Frontend/`.
  - **Common / Shared UI:** Reusable SaaS primitives go in `Frontend/components/ui/`; public section primitives go in `Frontend/components/website/shared/`; shared cross-persona portal widgets go in `Frontend/components/portal/`.
  - **Theme Overrides:** Per-theme UI variants must stay under `Frontend/components/themes/<theme-slug>/components/` across all 9 themes.
  - **API & Frontend Services Helpers:** Keep transport, token, pattern, and store helpers in `Frontend/utils/`, `Frontend/composables/`, `Frontend/stores/`, and `Frontend/types/` — never call APIs inline inside component `<script setup>` blocks when a helper/composable fits.

---

## 3. State, Routing, SSR Safety & API Discipline

### A. Nuxt 3 White-Label Portal (`Frontend/`)

1. **SSR-Safe Reactivity & Lifecycle:**
   - Put cross-component SSR-hydrated state in Pinia (`stores/theme.ts`, `stores/auth.ts`) synced via `plugins/sync-theme-store.ts` or Nuxt `useState(...)` — never module-level mutable singletons (causes cross-request leakage in SSR).
   - Guard all browser globals (`window`, `document`, `localStorage`, `ResizeObserver`, `XMLHttpRequest`) inside `import.meta.client` or `onMounted`.
   - Always pair `window.addEventListener`, `ResizeObserver`, or `setInterval`/`setTimeout` in `onMounted` with teardown in `onBeforeUnmount`.
2. **Same-Origin Multi-Tenant Transport (`Frontend/utils/api.ts`):**
   - Never hardcode `http://localhost:8000` or central API hostnames in `.ts` / `.vue` / `.env` files (`runtimeConfig.apiUrl` handles internal SSR `http://nginx`; browser uses relative `''` -> same-origin `/api/*`).
   - Use exclusively:
     - `portalFetch<T>(path, opts)` for JSON API requests (automatically injects `X-Portal-Hostname`, `X-Internal-Proxy-Secret` on SSR, `Authorization: Bearer`, `credentials: 'same-origin'`).
     - `portalBlobFetch(path, token)` for protected binary downloads (PDF/DOCX/ICS).
     - `uploadWithProgress(path, formData, { token, onProgress })` for tracked file uploads.
     - `getSocialAuthUrl()` / `resolveStorageUrl()`.
   - Never allow unvalidated `?preview_host=` overrides outside verified preview sessions, and normalize `/storage/[...path]` proxy inputs in `server/routes/storage/[...path].get.ts` to block path traversal (`..`).
3. **Middleware & Auth State (`Frontend/middleware/`, `Frontend/stores/auth.ts`):**
   - Protect private pages with route middleware (`employee-auth.ts`, `employer-auth.ts`, `referral-auth.ts`, `permission.ts`) and `usePermissions()`. Keep Pinia `authStore` fail-closed on empty/unverified sessions cleanly where backend permissions are authoritative.
4. **CSS & `postMessage` Safety:**
   - Validate `event.origin` and `event.source` before applying `postMessage` payloads (`DEMO_PORTAL_THEME_PREVIEW`, `DEMO_PORTAL_NAVIGATE`, `DEMO_PORTAL_FOCUS_COMPONENT`), and never use `'*'` as `postMessage` targetOrigin.
   - Sanitize dynamic CSS/font strings before style/head binding, never apply `overflow: hidden` to header/sticky containers via `frameStyle`, preserve patterns when `bg_color === 'transparent'`, and keep inner card contrast synced with `heroCardIsDark`.

### B. Company / Admin Vite Surface (`main-admin/resources/js/`)

- Keep shared Website Builder & Theme Selection state consolidated in `useThemeBuilderState.js` + `themeSchemaConfig.js` — extract sub-components cleanly instead of duplicating form controls or business state across `WebsiteBuilder.vue` and `ThemeSelection.vue`.
- Always perform mutations via TanStack Vue Query `useMutation` wrapping `resources/js/utils/api.js`.
- Only persist disk deletes of old `section_image` / uploaded media once the corresponding save succeeds (`confirmRevert` must always recover valid assets).

---

## 4. Keeping Frontend Code, Types & Skills Up to Date

Whenever editing frontend files, enforce this synchronization pass before finishing:

1. **Contract & Schema Lockstep:**
   - When adding or modifying theme settings, component slugs, page mappings, widths, or pattern keys: sync **all four** layers in the same PR — `main-admin` validation (`CompanyThemeController`, `ComponentSeeder`), builder schema (`themeSchemaConfig.js`), Nuxt TypeScript types (`Frontend/types/theme.ts`), and runtime helpers (`useComponentSettings.ts`, `themeTokens.ts`, `themePatterns.ts`).
   - When updating shared layout structure across themes, verify parity across all 9 directories in `Frontend/components/themes/*` and `Frontend/components/website/*`.
2. **Prune Dead Code & Legacy Artifacts Immediately:**
   - Check component/composable reference counts when refactoring — remove unused components (e.g., retire unreferenced primitives like `ThemeCard.vue` / `ThemeContainer.vue` or wire them in cleanly) and never reintroduce standalone Docker/env scripts (`Frontend/docker-compose.yml`, `Frontend/setup.sh`, `Frontend/.env` central API overrides).
3. **Update `.agents/skills/`:** Whenever a new composable pattern, lint rule, build requirement, or UI invariant is added, update the matching skill file (`frontend-coding-standards`, `vue-component-standards`, or `multi-theme-layout-management`).
4. **Full Verification Gate:**
   ```bash
   # Frontend (Nuxt 3 + TS)
   npm --prefix Frontend run format:check
   npm --prefix Frontend run lint
   cd Frontend && ./node_modules/.bin/tsc --noEmit
   npm --prefix Frontend run build

   # Admin / Company Vite JS & Vue
   npm --prefix main-admin run format:check
   npm --prefix main-admin run lint
   npm --prefix main-admin run build

   # Repo security & integrity scan
   ./scripts/verify-repo-integrity.sh
   ```
