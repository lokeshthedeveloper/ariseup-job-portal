---
name: vue-component-standards
description: >
  Comprehensive coding standards and architectural rules for Vue 3 components 
  in the demo-portal frontend. This is strictly based on the golden standard 
  established in ThemeSelection.vue. Use this skill whenever you are 
  creating, editing, or reviewing Vue components.
---

# Demo Portal — Vue Component Standards

> **Perspective**: Every Vue component must rigidly follow the pattern established in `ThemeSelection.vue`. Consistency is key to maintainability. Deviations from this pattern will cause bugs, UI inconsistencies, and performance issues.

## 1. File Structure & Setup

- Always structure files with `<template>` at the top and `<script setup>` at the bottom.
- Never use `<style scoped>` or `<style>` blocks. Styling must be done exclusively using Tailwind CSS utility classes.
- Always use Vue 3 Composition API with `<script setup>`.

## 2. Props Definition

- Props must be defined using `defineProps`.
- Every prop must have a `type` defined (e.g., `String`, `Array`, `[Number, String]`).
- Every prop must explicitly declare `default` or `required: true`.
- Example:
  ```javascript
  const props = defineProps({
    themes: {
      type: Array,
      required: true,
      default: () => []
    },
    primaryColor: {
      type: String,
      default: '#4f46e5'
    }
  });
  ```

## 3. State Management

- Use `ref` for local reactive state.
- Prefix local state variables with `internal` if they are shadowing props (e.g., `internalPrimaryColor`).
- Initialize state derived from props inside the `onMounted` lifecycle hook. Do not initialize directly in the root of the `<script setup>`.

  ```javascript
  const internalSelectedComponents = ref({});
  
  onMounted(() => {
    // Initialize default states safely
    props.components.forEach(c => {
      internalSelectedComponents.value[c.id] = null;
    });
  });
  ```

## 4. API & Data Mutation (CRITICAL)

- **Never** make direct Axios or Fetch calls (`api.post`, `api.put`) outside of TanStack Query.
- Always import the centralized API client from `../../utils/api` (adjust relative path as needed).
- Use `@tanstack/vue-query`'s `useMutation` for all side effects/network requests.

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
    onError: () => {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }
  });
  ```

## 5. UI State & Error Handling

- Drive the UI completely using TanStack Query's reactive properties (`isPending`, `isSuccess`, `isError`, `error`).
- **Loading State:** 
  - Use `isPending` to disable submit buttons (`:disabled="isPending"`).
  - Conditionally render inline SVG spinners and change button text (e.g., "Saving...").
  - Dim disabled buttons (`:class="isPending ? 'opacity-75 cursor-not-allowed' : ''"`).
- **Alert Banners:** 
  - Use conditional rendering (`v-if="isSuccess"` and `v-if="isError"`) at the top of the component to show alert banners.
  - Success banner style: `bg-emerald-50 border border-emerald-200 text-emerald-800`.
  - Error banner style: `bg-red-50 border border-red-200 text-red-800`.
  - Parse error messages gracefully (`{{ error?.response?.data?.message || 'Failed...' }}`).
  - Include dismiss buttons that call the `reset()` function from `useMutation`.

## 6. UI/UX Design Philosophy (Modern Classic)

- **Colors:** Use standard Tailwind colors. Avoid heavy gradients.
- **Borders & Shadows:** Use `rounded-md`, `rounded-lg`, or `rounded-xl` for containers. Use subtle borders (`border-slate-200`) and light shadows (`shadow-sm`).
- **Interactive Elements:**
  - Standard button sizing: `px-6 py-2.5 text-sm`.
  - Provide smooth transitions: `transition-all duration-200`.
  - Add focus rings for accessibility: `focus:ring-2 focus:ring-offset-2 focus:ring-indigo-600`.
  - Hover states should slightly darken the background or border.
- **Icons:** Use inline, lightweight SVGs for icons. Avoid external icon libraries unless absolutely necessary.
- **Avoid:** Overly bouncy animations, extreme padding, or glassmorphism. Keep it clean, snappy, and enterprise-ready.

## 7. Form Handling

- Forms should use `@submit.prevent="submitFunction"` on the form tag itself, rather than `@click` on the submit button.
- Extract complex payload mapping logic into the submit function inside the script block, keeping the template clean.
