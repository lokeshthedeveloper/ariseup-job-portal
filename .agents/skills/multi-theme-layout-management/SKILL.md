---
name: multi-theme-layout-management
description: >
  Guidelines, 25-component & 13-theme-template inventories, responsive multi-layout
  widths, inner card customization, interactive patterns, Website Builder live
  preview bridge, persona routing, UI/CSS safety rules, and verification checklist
  for Frontend/components/themes/, Frontend/components/portal/, and
  Frontend/components/website/.
---

# Multi-Theme & Multi-Layout Management

This skill defines the architecture, customization schema, UI safety invariants, and verification workflow for all 9 white-label themes, shared portal shells, multi-layout width presets, and live Website Builder integration in `demo-portal`.

---

## 1. The 9 White-Label Themes & Runtime Engine

All per-theme overrides live under `Frontend/components/themes/<theme-slug>/components/`. Active **9 theme slugs** (`ThemeSeeder.php`):

1. `default-theme` — Minimal Modern (`arrow-link`, `left-rail`) _(alias: `default`)_
2. `dark-theme` — Dark Command (`terminal-glow`, `obsidian-command`, `isDark: true`) _(alias: `dark`)_
3. `light-theme` — Airy Pastel (`pastel-pill`, `floating-topbar`) _(alias: `light`)_
4. `corporate-theme` — Enterprise Registry (`square-registry`, `enterprise-tabs`) _(alias: `corporate`)_
5. `creative` — Gradient Studio (`gradient-pill`, `studio-tabs`)
6. `bold` — Bold Brutalist (`brutalist-block`, `brutalist-blocks`)
7. `classic` — Editorial Serif (`serif-underline`, `editorial-masthead`)
8. `modern` — Mono Compact SaaS (`mono-chip`, `compact-rail`)
9. `professional` — Executive Dock (`outlined-btn`, `executive-dock`)

- **Token Profiles:** Visual identities, button/input/card/table/badge classes, workspace navigation modes, and Google Fonts helpers live in `Frontend/utils/themeTokens.ts` (`PROFILES`, `getThemeProfile()`, `normalizeThemeSlug()`, `resolveWidthPreset()`, `getLayoutContainerClass()`, `getSectionFrameClass()`, `getCardVariantClass()`, `resolveCssFontFamily()`, `getFontStylesheetUrl()`).
- **Theme Resolution & Caching:** `Frontend/composables/useThemeConfig.ts` loads templates via `import.meta.glob('~/components/themes/**/*.vue')` + `getThemeComponent()`, checks section visibility (`isComponentVisible()`), resolves precedence (`component override -> None ('default-theme') -> portal base theme`), supports live draft injection (`applyLivePreviewDraft()`), and handles dev-only `?theme=<slug>` overrides (`isDevThemeOverrideEnabled()`).
- **CSS Variable Injection & Layout Chrome:** `Frontend/app.vue` injects `--color-primary-*`, `--color-secondary-*`, `--portal-font-family`, dynamic font stylesheets, and favicon. `Frontend/layouts/theme.vue` renders `theme-${activeThemeSlug}`, switches workspace topbars on `/employee/*`, `/employer/*`, `/referral/*`, `/chat`, `/seeker/*`, `/provider/*`, aligns `sidebar` (`left` / `right`), manages direct hero overlay (`isDirectHeroOverlay`), and syncs `--portal-hero-header-h` via `ResizeObserver`.

---

## 2. Component Inventory (25 Seeded Slugs = 13 Theme Templates + 12 Shared Sections)

Do **not** maintain stale counts — `ComponentSeeder.php` seeds **25 components** split cleanly between per-theme templates and theme-aware shared sections:

### A. 13 Per-Theme Templates (`Frontend/components/themes/<theme-slug>/components/`)

Every one of the 9 theme directories implements these **13 `.vue` files**:

1. `header.vue` (`header`) — Delegates logo to `PortalLogo.vue`, auth controls to `PortalAuthControls.vue`, mobile nav to `PortalMobileMenu.vue`, sticky & transparent overlay over Hero (`isTransparentHeader`, `isHeroMergedHeader`, `isDirectHeroOverlay`).
2. `footer.vue` (`footer`) — Configured column layout (`2_col | 3_col | 4_col`), footer logo toggle, `PortalSocialIcons.vue`, CMS pages (`nav_pages`), and copyright text.
3. `sidebar.vue` (`sidebar`) — Optional left/right rail aligned from the top of content alongside the Hero (`sidebarPosition`, `sidebarWidth`, `collapsible`).
4. `navigation.vue` (`navigation`) — Horizontal/vertical navigation ribbon gated by `portal_mode` & `usePermissions()`.
5. `hero.vue` (`hero-section`, aliased with `hero` / `slider`) — Primary hero banner using `bannerAppearance`, `PortalHeroPatternLayer.vue`, showcase card (`cardSurfaceStyle`, `cardFrameClass`, `getShowcaseCardClass()`), `HeroSearchForm.vue`, trending tags & Browse Companies toggles.
6. `banner-with-search-job-form.vue` (`banner-with-search-job-form`) — **Explore / Browse by Category** showcase (`BrowseCategoriesGrid.vue`, category pillars, distinct per-theme layouts — **not** a duplicate "Find Your Dream Job" search box).
7. `why-choose-us.vue` (`why-choose-us`) — Feature/benefit pillars & real portal stats with customizable columns/icon/card layout.
8. `featured-companies.vue` (`featured-companies`) — Live hiring employers (`TopEmployersGrid.vue`) with configurable `companies_limit` and slider toggle.
9. `testimonial.vue` (`testimonial`) — Dynamic testimonials (`RatingStars.vue`, slider/grid layouts, configurable `author_layout`).
10. `ready-to-get-started.vue` (`ready-to-get-started`) — Persona-aware CTA routing Candidates (`/employee/register` or `/jobs`) and Employers (`/employer/register` or `/employer/jobs/create`).
11. `employee-login.vue` (`employee-login`) — Candidate sign-in form wrapper with OTP, multi-profile selector, and `SocialAuthButtons.vue`.
12. `employee-registration.vue` (`employee-registration`) — Dynamic registration layout supporting `registration_form_config`, `ResumeUploadField.vue`, privacy consent notes, and ownership proof prompts.
13. `employee-dashboard.vue` (`employee-dashboard`) — Wraps `EmployeeDashboardShell.vue` with per-widget visibility toggles (`isSectionShown`: `show_header_card`, `show_stats`, `show_trend_chart`, `show_work_mode_chart`, `show_applications`, `show_recommended_jobs`, etc.).

### B. 12 Shared Theme-Aware Modules (`Frontend/components/website/` & `Frontend/components/portal/`)

Resolved by `useResolvedSectionTheme(slug)` and `getThemeProfile(themeSlug)` so all 25 DB slugs adapt automatically across all 9 themes without 9× duplicate pages:

- **Public & Directory Sections (`website/`):** `JobsListingSection.vue` (`jobs-listing` with `jobs_limit` & slider), `JobDetailsSection.vue` (`job-details`), `CompanyListingsSection.vue` (`company-listings`), `PricingSection.vue` (`pricing-section`), `BlogSection.vue` + `BlogDetailSection.vue` (`blog-section`), `AboutSection.vue` (`about-section`), `ContactSection.vue` (`contact-section`), `ResumeServicesSection.vue` (`resume-services-section`).
- **Employer & Public Candidate (`website/` & `portal/`):** `PublicCandidateProfile.vue` (`candidate-profile`), `EmployerAuthShell.vue` (`employer-login`, `employer-registration`), `EmployerDashboardShell.vue` (`employer-dashboard` with `show_header_card`, `show_stats`, `show_trend_chart`, `show_pipeline_funnel`, `show_recent_jobs`, etc.).
- **Shared Auth & Profile (`portal/`):** `PortalWorkspaceShell.vue`, `WorkspaceHeader.vue` + `EmployeePortalHeader.vue` / `EmployerPortalHeader.vue`, `CandidateProfileHeroCard.vue`, `CandidateQuickLinksRail.vue`, `ProfileCareerSections.vue`, `ResumePaperPreview.vue`, `CandidateResumePreview.vue`, `ResumeUploadField.vue`, `SocialAuthButtons.vue`, `PortalPrivacyPolicyContent.vue`, `EmployeeWorkspaceCards.vue`, `profile/*`, `resume/*`, `sharing/*`.
- **Shared UI Primitives (`website/shared/`):** `HeroSearchForm.vue`, `PortalHeroPatternLayer.vue`, `SectionMediaSlot.vue`, `JobShowcaseCard.vue`, `ThemeButton.vue`, `ThemeBreadcrumb.vue`, `ThemeEmptyState.vue`, `ThemePagination.vue`, `TrustPartnersStrip.vue`, `PillarIcon.vue`. _(Audit note: `ThemeCard.vue` and `ThemeContainer.vue` currently have zero usages — either adopt them or remove dead files during cleanup.)_

---

## 3. Multi-Layout Width System, Customization Schema & Website Builder

### Responsive Width Classes (`Frontend/assets/css/main.css` & `themeTokens.ts`)

- Supported presets (`SectionWidthPreset`): `inherit`, `full` (`none`), `fluid` (`1600px`), `wide` (`1440px`), `boxed` (`80rem` + `.section-boxed-frame` border/radius/margin), `standard` (`80rem`), `contained` (`72rem`), `narrow` (`56rem`), `compact` (`48rem`), with responsive horizontal padding across `sm`, `lg`, and `xl`.
- Components apply `sectionFrameClass` to the outer `<section>` and `containerClass` to inner containers so every section responds independently while inheriting `tenant_settings.layout_structure` when set to `inherit`.

### Comprehensive Section, Inner Card & Media Controls (`useComponentSettings.ts`, `themeSchemaConfig.js`)

- **Brand, Logo & Banner Fallback:** `logo_size` (`small`, `medium`, `large`), `font_family`, `primary_color`, `secondary_color`, uploaded `home_banner_image` OR theme-tinted patterns (`Frontend/utils/themePatterns.ts` + animated mouse-reactive `PortalHeroPatternLayer.vue` supporting `floating-bubbles`, `orbital-bokeh`, `hover-spotlight`, `parallax-waves`, `spiral-vortex`, `thin-flow`, `spider-web`, `leaf-waves`, `prism-beams`, `nordic-chevrons`, `silk-sweep`, `layered-ocean`, `dual-crest`, `auroral-ribbons`, `pearl-crest`, `fluid-blobs`, `duotone-rings`, `solid-minimal`, `mesh-glow`).
- **Typography & Borders:** `font_family`, `heading_font_size`, `heading_weight`, `body_font_size`, `border_width`, `border_style`, `border_color`, `border_radius`.
- **Inner Card Styling (`card_*`):** `card_layout` (`framed`, `wide-card`, `split-card`, `open`), `card_width`, `card_padding`, `card_shadow`, `card_style` (`elevated`, `bordered`, `flat`, `glass`), `card_bg_color`, `card_border_*`, resolved cleanly through `cardSurfaceStyle`, `cardFrameClass`, `cardVariantOverrideClass`, `getShowcaseCardClass()`.
- **Header & Heading Controls:** Transparent header mode (`bg_color: 'transparent'`) blends Hero background/pattern behind the header cleanly; `text_alignment` (`left | center`) controls `isHeaderCentered()`, `sectionHeaderAlignClass()`, and `splitHeaderWrapClass()`.

### Live Split-Screen Website Builder (`/company/website-builder` & `/company/theme`)

- `WebsiteBuilder.vue` and `ThemeSelection.vue` share state via `useThemeBuilderState.js`, `ComponentStyleControls.vue`, and `themeSchemaConfig.js`.
- Real-time preview renders `/ ?preview_token=...` inside an iframe (`Desktop / Tablet / Mobile` viewports + Page Switcher across Public Website & Auth Portals) synced via `postMessage`:
  - Parent -> Iframe: `DEMO_PORTAL_THEME_PREVIEW`, `DEMO_PORTAL_NAVIGATE`, `DEMO_PORTAL_FOCUS_COMPONENT`
  - Iframe -> Parent: `DEMO_PORTAL_PREVIEW_READY`, `DEMO_PORTAL_ROUTE_SYNC`

---

## 4. Critical Multi-Layout & Preview UI/Security Invariants

Enforce these rules whenever editing theme templates, composables, or `app.vue`:

1. **NEVER Set `overflow: hidden` on `header`, `sidebar`, or Sticky Ancestors:**
   - Setting `style.overflow = 'hidden'` inside `frameStyle` (`useComponentSettings.ts:216-218`) whenever `borderRadius !== '0px'` **clips dropdown menus** inside `header`/`navigation` and **breaks `position: sticky`** descendants (like sticky header and `employee-registration` sticky sidebar). Never add `overflow: hidden` to global `containerStyle` / `header` wrappers; clip media/cards specifically instead.
2. **Use `heroCardIsDark` for Inner Card Text Contrast & Reset Gradients on Card Overrides:**
   - Inner Hero / CTA cards must bind heading/subtitle colors to `heroCardIsDark` rather than `bannerAppearance.isDarkSurface` (fixes invisible white text on white `card_bg_color` in `modern/components/hero.vue`).
   - Whenever `card_style` (`elevated`, `bordered`, `flat`) or `card_layout === 'open'` overrides a gradient card (`creative/components/hero.vue`, `creative/components/ready-to-get-started.vue`, or `modern/components/hero.vue`), ensure inline `backgroundImage` / Tailwind `bg-gradient-to-*` classes are suppressed and `<PortalHeroPatternLayer>` inside the card is hidden when `cardLayout === 'open'`.
3. **Preserve Hero Patterns on `bg_color: 'transparent'`:**
   - Filter out `'transparent'` (`hasCustomBg ? bgColor.value : ''`) before passing `customBgColor` into `buildHomeBannerAppearance()`, otherwise setting `bg_color: 'transparent'` clears hero patterns/gradients unintentionally.
4. **Keep `hero-section` / `slider` Visibility Aliases Decoupled:**
   - Avoid requiring three separate `isComponentVisible('hero-section') && isComponentVisible('hero') && isComponentVisible('slider')` checks (`index.vue` / `useComponentSettings.ts`), because hiding an unused legacy `slider` row breaks `hero-section` visibility and header transparency.
5. **Harden Preview `postMessage`, `preview_host`, Preview Expiry & Draft Image Cleanup:**
   - Validate `event.origin` (against known platform/tenant origins) and `event.source === window.parent` / `iframe.contentWindow` in `app.vue` and `useThemeBuilderState.js` instead of using wildcard `'*'` `targetOrigin` or trusting arbitrary `?preview_token=` strings.
   - Remove/restrict unconditional `?preview_host=` overrides in `Frontend/utils/api.ts` so client API requests cannot silently switch tenants outside an authenticated preview session.
   - Surface expired/invalid `preview_token` errors explicitly in `useThemeConfig.ts` rather than silently falling back to live DB config.
   - Do not delete previously saved `section_image` files from disk immediately inside `onSectionImageSelected` / `clearSectionImage` before "Save Changes" persists — deleting before Save leaves **Revert Changes** pointing to a `404` URL.

---

## 5. Persona Separation, Bilingual Mode & Verification Checklist

- **Strict Persona Routing:** Never link tenant employers/candidates in Nuxt headers or footers to `/company/*` or `/admin/*`. Keep Employee (`/employee/*`, `/@[username]`, `/profile/[slug]`), Employer (`/employer/*`), Referral (`/referral/*`), Hyperlocal (`/services*`, `/seeker/dashboard`, `/provider/dashboard`), and Public (`/`, `/jobs*`, `/companies`, `/pricing`, `/blog*`, `/about`, `/contact`, `/privacy-policy`, `/resume-services`, `/pages/[slug]`) strictly separated. Always fire `POST` API logouts and remove dead `#` links.
- **English-Only Corporate vs Bilingual Hyperlocal:** `corporate_erp` is strictly English-only (`en`); only `hyperlocal_services` / `hybrid` render `useHyperlocalLocale()` (`en`/`hi`) controls on Hyperlocal pages.
- **SSR Stability:** Ensure profile/dashboard pages resolve cleanly on hard page refresh without layout distortion (`inlineStyles: true` in `nuxt.config.ts`, deterministic SSR/CSR state via `useState` & Pinia `sync-theme-store.ts`).

### Verification Checklist (Run inside `Frontend/`)

- [ ] `npm run lint` (0 errors, resolve warnings)
- [ ] `npm run format:check` (Prettier clean)
- [ ] `./node_modules/.bin/tsc --noEmit` (0 TypeScript errors)
- [ ] `npm run build` (Nuxt 3 SSR + Vite client/server build succeeds)
- [ ] Verify responsive viewports (Desktop, Tablet, Mobile), dark/light contrast, sticky header/dropdowns, inner card overrides, and hard-refresh rendering.
- [ ] Run `./scripts/verify-repo-integrity.sh` from repository root.
