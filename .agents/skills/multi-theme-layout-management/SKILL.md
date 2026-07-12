---
name: multi-theme-layout-management
description: >
  Guidelines, templates, and procedures for managing, editing, adding, and 
  updating multiple theme layouts (header, footer, navigation, employee-login, 
  employee-registration, employee-dashboard) under Frontend/components/themes/.
---

# Multi-Theme Layout Management

This skill outlines the standard patterns for managing, adding, and updating the multi-tenant theme layouts in the Demo Portal workspace.

## 1. Theme-Based Architecture Overview

Demo Portal supports multi-tenant white-label themes. The Nuxt frontend dynamically resolves and loads layout components from specific subfolders based on the active company configuration. 

All themes are located in:
`Frontend/components/themes/`

Each theme directory must have a nested `components/` folder:
`Frontend/components/themes/<theme-slug>/components/`

### The 11 Standard Layout Components

Every theme must implement exactly these 11 components under its `components/` directory:

1. **`header.vue`**: Top header section, containing company branding/logo, navigation links, and auth controls.
2. **`footer.vue`**: Bottom page footer, containing corporate links, social icons, newsletter signups, and copyright.
3. **`navigation.vue`**: Mobile or sidebar navigation menu, defining link lists.
4. **`employee-login.vue`**: Styled form and logic for employee portal authentication.
5. **`employee-registration.vue`**: Registration form layout for new employee accounts.
6. **`employee-dashboard.vue`**: The landing view and stats overview layout for authenticated employees.
7. **`banner-with-search-job-form.vue`**: The main hero/banner section typically shown on the home page with a job search form.
8. **`why-choose-us.vue`**: A feature section detailing the benefits of the portal.
9. **`testimonial.vue`**: A section displaying user or client testimonials.
10. **`ready-to-get-started.vue`**: A call-to-action block encouraging users to register or post jobs.
11. **`featured-companies.vue`**: A grid or carousel displaying top hiring companies.

---

## 2. Guidelines for Design and Layout Updates

When a change is requested for a layout (e.g. "Add a contact link to the footer" or "Modify the header's user dropdown"), you must ensure the updates are propagated correctly.

### Syncing Changes Across All Themes
1. **Identify Target Files**: Find the file you need to modify in every single active theme directory:
   - `corporate-theme`
   - `dark-theme`
   - `default-theme`
   - `jobstock`
   - `light-theme`
   - `modern`
   - `professional`
2. **Apply Changes with Aesthetic Care**:
   - Apply the functional changes (HTML markup, script logic, new links, etc.) to all theme copies.
   - **Retain Theme-Specific Styles**: Keep the color utility classes, spacing, and styling classes that match the specific theme (e.g., use slate/dark colors in `dark-theme`, vibrant colors in `jobstock`, and clean minimalist styles in `default-theme`).
3. **Do not use placeholders**: Use real links, working inline SVG icons, and proper i18n/translated text if necessary.

---

## 3. Adding a New Theme Layout

To add a new theme layout to the application:

1. **Create Directory**:
   Create the theme folder structure:
   `Frontend/components/themes/<new-theme-slug>/components/`

2. **Seed Standard Components**:
   Copy the 11 standard components from an existing base theme (e.g., `default-theme`) into your new theme folder to use as a starting template.

3. **Customize Design**:
   - Refactor Tailwind classes to apply the new theme's color palette, borders, border-radii, and hover transitions.
   - Refrain from adding `<style>` or `<style scoped>` blocks (rely purely on Tailwind CSS utility classes).

4. **Verify Dynamic Import**:
   - Ensure the new theme's directory and file names match the database slugs.
   - Vite's glob import (`const themeComponents = import.meta.glob("~/components/themes/**/*.vue");` in `useThemeConfig.ts`) will automatically register the new components on compilation.

---

## 4. Verification Checklist

After editing or creating theme components:

- [ ] Check console logs in the browser to ensure there are no compilation or HMR issues.
- [ ] Verify both Desktop and Mobile layouts for all modified themes.
- [ ] Confirm that theme-specific custom colors are consistently applied.
- [ ] Ensure that custom auth flow elements (e.g. in login/registration) follow the patterns in `vue-component-standards`.
