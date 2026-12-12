---
name: vue-component-standards
description: >
  Coding, styling, data-fetching, RBAC, and linting standards for Vue 3
  components across both surfaces in demo-portal: (1) Frontend/ Nuxt 3 SSR +
  TypeScript white-label portal, and (2) main-admin/resources/js/ Admin/Company
  Vite Vue 3 widgets (such as ThemeSelection.vue and RolePermissionMatrix.vue).
---

# Demo Portal — Vue 3 & Nuxt 3 Component Standards

`demo-portal` has two Vue 3 surfaces. Apply the shared rules across both and follow the transport/typing conventions specific to each surface.

---

## 1. Universal Rules (Both `Frontend/` & `main-admin/resources/js/`)

1. **Component Structure:** Always place `<template>` first, `<script setup>` (or `<script setup lang="ts">` in Nuxt) at the bottom.
2. **Styling:** Never use `<style>` or `<style scoped>` blocks. Style exclusively with Tailwind CSS utility classes.
3. **Design System (Modern Classic):**
   - Standard Tailwind palette (`slate`, `indigo`, `emerald`, `amber`, `red`) or CSS theme palette variables in Nuxt themes—avoid heavy gradients or glassmorphism unless matching an existing creative theme.
   - Crisp surfaces (`rounded-md`, `rounded-lg`, or `rounded-xl`, subtle borders `border-slate-200`, `shadow-sm`).
   - Accessible focus rings (`focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:ring-offset-2`), clean transitions (`transition-all duration-200`), lightweight inline SVGs.
4. **Forms & Reactive State:**
   - Bind submissions via `@submit.prevent="handler"` on `<form>`.
   - Shadow mutable copies of props using an `internal*` prefix (`internalName`, `internalSelectedIds`) and sync safely via `onMounted` / `watch`.
   - Always render explicit loading (`disabled`, spinner), empty, error, and success states cleanly.
5. **Security & Code Integrity:**
   - Never use `v-html` on untrusted user input or inject inline scripts/evals (`Function`, `eval`).
   - Follow ESLint + Prettier formatting (`npm run lint` and `npm run format:check` in both workspaces).

---

## 2. Admin / Company Vite Widgets (`main-admin/resources/js/components/`)

Reference implementations: `ThemeSelection.vue`, `RolePermissionMatrix.vue`.

- **Script & Props:** Use `<script setup>` with explicit `defineProps` (`type`, `default` / `required: true`) and `defineEmits`.
- **HTTP Client:** Import the centralized Axios client from `../../utils/api` (`resources/js/utils/api.js`) which handles CSRF headers automatically.
- **Mutations (`@tanstack/vue-query`):** Always wrap writes (`PUT`, `POST`, `DELETE`) in `useMutation` and drive UI alerts/disabled states from `isPending`, `isSuccess`, `isError`, `error`, and `reset()`:

```javascript
const { isPending, isError, isSuccess, error, mutate, reset } = useMutation({
  mutationFn: async (payload) => {
    const response = await api.put(props.submitUrl, payload);
    return response.data;
  },
  onSuccess: () => {
    window.scrollTo({ top: 0, behavior: 'smooth' });
    setTimeout(() => reset(), 5000);
  },
});
```

- **Dev / Build Workflow:** Use `npm run dev` (or `composer dev`) during active Laravel Blade/Vite work; run `npm run lint`, `npm run format:check`, and `npm run build` before finalizing.

---

## 3. White-Label Tenant Nuxt 3 Portal (`Frontend/`)

Reference implementations: `Frontend/utils/api.ts`, `Frontend/composables/*`, `Frontend/stores/*`, `Frontend/components/portal/*`.

### Script, Typing & SSR Safety
- Always use `<script setup lang="ts">`, typed `defineProps<Props>()` / `withDefaults()`, and TypeScript interfaces from `Frontend/types/`.
- Keep code SSR-safe: use `useState` / Pinia stores for shared SSR state and guard `window`, `document`, or `localStorage` inside `import.meta.client` or `onMounted`.

### Tenant-Aware API Calls (`portalFetch`)
- **NEVER** call raw `fetch('http://localhost:8000/...')` or bypass hostname headers.
- Always use `portalFetch` (`~/utils/api.ts`), which resolves SSR vs CSR `runtimeConfig.apiUrl` / `runtimeConfig.public.apiUrl`, injects `X-Portal-Hostname` (`getCurrentHostname()`), and attaches `Authorization: Bearer <token>`:

```typescript
const data = await portalFetch<{ success: boolean; data: JobPosting[] }>('/api/portal/jobs', {
  method: 'GET',
  query: filters,
  token: authStore.token,
});
```

### RBAC, Feature Ceilings & Auth Guards
- Check feature flags and permissions with `usePermissions()` (`hasFeature('module')`, `can('module.action')`) backed by `enabled_features[]` in `useThemeStore()` and `permissions[]` in `useAuthStore()`.
- Protect authenticated and feature-gated pages with Nuxt route middleware (`Frontend/middleware/permission.ts` and persona auth middleware).
- Remember: frontend guards improve UX; backend `CheckFeaturePermission` middleware & record ownership policies remain authoritative.

### Implementation-Plan Domain UI Requirements
1. **Multi-Company & Multi-Profile Candidate Auth (`employee/login.vue`, `employee/register.vue`, `employee/dashboard.vue`):**
   - Handle `409 ACCOUNT_EXISTS_VERIFY_OWNERSHIP` by prompting for existing password or Email/Mobile OTP before linking `company_employee`.
   - Never display other companies' names on existing-account prompts.
   - Surface `pending | approved | rejected | suspended` membership states clearly; when `allow_multiple_profiles_per_contact` is enabled, render the Profile Selector + Switcher and `+ Create New Profile`.
2. **Talent Search, Privacy & Single-Charge Resume Unlocks (`employer/talent-search.vue`, `employer/candidates.vue`):**
   - Clearly separate **Internal Search** (current tenant pool) vs **Talent Network Search** (cross-company badge, source company shown only when permitted by privacy rules).
   - Display masked contact details before unlock and reveal unlocked contact fields cleanly without charging twice; show wallet credit costs and remaining company/allocated recruiter balances clearly.
3. **Unified Jobs & 6 Engagement Models (`employer/jobs/*`, `jobs/[slug].vue`):**
   - Support Self-Managed, Company-Assisted, Fixed Interview Package, Fixed Hiring Package, Success-Fee Recruitment, and Referral Campaign options cleanly alongside full job fields and screening questions.
4. **Referral Partner Portal (`referral/*`):**
   - Display active referral package quota, KYC gate, attribution period, available referral campaigns/links (`?ref=`), commission ledger, UPI/payout settings, and payout history.
5. **Corporate English-Only vs. Hyperlocal Bilingual:**
   - Keep corporate pages strictly English-only.
   - Use `useHyperlocalLocale()` (`en`/`hi`) strictly on Hyperlocal Services routes (`/services*`, `/seeker/dashboard`, `/provider/dashboard`) when enabled by `portal_mode`.

---

## 4. Lint, Format & Verification Workflow

Before completing any Vue / TypeScript / Nuxt change:

- **Frontend (`Frontend/`):**
  ```bash
  npm --prefix Frontend run lint
  npm --prefix Frontend run format:check
  ./Frontend/node_modules/.bin/tsc -p Frontend/.nuxt/tsconfig.json --noEmit
  npm --prefix Frontend run build
  ```
- **Admin Vite JS/Vue (`main-admin/`):**
  ```bash
  npm --prefix main-admin run lint
  npm --prefix main-admin run format:check
  npm --prefix main-admin run build
  ```
