# Demo Portal - Agent Context & Rules

This skill file provides the necessary context, project features, and technical constraints for AI agents working on the `demo-portal` repository. 

## 1. Project Overview & Core Features
- **Project Type:** Multi-Tenant Job Portal Platform.
- **Core Entities:** 
  - **Admin:** Manages the entire platform.
  - **Company:** Multi-tenant dashboard where companies register, manage their profiles, configure theme preferences, and (eventually) post jobs.
  - **Candidate/Frontend:** Public-facing site for job seekers (Home, Blog, Contact, etc.).
- **Key Features Configured:**
  - **Dynamic Theming System:** Companies can select a global `primary_color` and `secondary_color`, as well as assign specific themes to individual UI components via the `ThemeSelection.vue` component.
  
## 2. Technology Stack
- **Backend:** Laravel 10/11
- **Frontend:** Vue 3 (Composition API, `<script setup>`)
- **Styling:** Tailwind CSS
- **State/Data Fetching:** TanStack Vue Query (`@tanstack/vue-query`)
- **Build Tool:** Vite

## 3. Docker & Environment Workflow
All commands MUST be run inside the Docker container (`job-portal-app` / `app`).
- **Composer:** `docker-compose exec app composer <command>`
- **Artisan:** `docker-compose exec app php artisan <command>`
- **NPM Install:** `docker-compose exec app npm install`

### Frontend Development (CRITICAL)
- **Do NOT** run `npm run build` during active development. It deletes the `public/hot` file and breaks hot-module replacement (HMR).
- **Always use the Vite Dev Server:** `docker-compose exec app npm run dev`
- Keep the dev server running in a separate terminal. Laravel will automatically detect it and serve instant updates to the browser.

## 4. Frontend Architecture & Integration
- **Vue Components:** Place components in logical subdirectories under `resources/js/components/` (e.g., `resources/js/components/company/theme/`).
- **Global Assets:** Vue components and Tailwind are loaded globally in `resources/views/company/layouts/app.blade.php` via `@vite(['resources/css/app.css', 'resources/js/app.js'])`. Do not push these assets in individual blade files.
- **API Calls & Axios:** 
  - ALWAYS use the centralized Axios client located at `resources/js/utils/api.js`.
  - Do NOT manually configure `X-CSRF-TOKEN` or `X-Requested-With` headers in individual components. The `api.js` client automatically intercepts requests and attaches the CSRF token from the layout's `<meta>` tag.

## 5. Vue Component Standards (Based on ThemeSelection.vue)
When creating or modifying Vue components, adhere STRICTLY to these patterns:
- **Syntax:** Always use `<script setup>` with Vue 3 Composition API.
- **Props:** Define props explicitly with `defineProps` including `type`, `required`, and `default` values.
- **State Initialization:** Use `ref` for local state. Initialize local reactive state from passed props inside `onMounted`.
- **API Mutations:** Use `@tanstack/vue-query` (`useMutation`) exclusively for API calls. NEVER call `api.put()` or `api.post()` directly outside of a Vue Query mutation block.
- **UI State Handling:** Always rely on TanStack Query's reactive variables (`isPending`, `isSuccess`, `isError`, `error`) to drive the UI.
  - Use `isPending` to disable buttons and show loading SVG spinners.
  - Render success/error alert banners dynamically using `v-if="isSuccess"` and `v-if="isError"`.
- **Styling:** Use 100% Tailwind CSS utility classes. Avoid `<style scoped>` blocks.

## 6. UI/UX Design Philosophy (Modern Classic)
We follow a **"Modern Classic"** design system:
- **Buttons & Interactive Elements:**
  - Standard, crisp sizing (e.g., `px-6 py-2.5 text-sm`).
  - Solid colors (e.g., `bg-indigo-600`) without heavy gradients.
  - Subtle styling: standard border radius (`rounded-md`), light drop shadows (`shadow-sm`).
  - Modern accessibility: clear focus rings (`focus:ring-2 focus:ring-indigo-600`).
  - Clean transitions (`transition-all duration-200`) and simple hover states (`hover:bg-indigo-700`).
- Avoid overly bubbly (`rounded-xl`), massive padding, bouncy translate animations, or aggressive glassmorphism unless explicitly requested.

## 7. General Agent Instructions
- Never assume a command was run on the host machine if it requires the Docker environment.
- Prefer specific, minimal edits over rewriting entire files.
- Ensure all Vue components use standard Tailwind utility classes rather than custom CSS where possible.
