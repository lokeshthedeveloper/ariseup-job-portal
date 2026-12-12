<template>
  <div
    class="bg-stone-50 text-stone-700 py-3 px-4 font-sans text-sm border-b border-stone-200"
    v-if="isVisible"
    :style="containerStyle"
  >
    <div class="container mx-auto flex flex-wrap justify-center gap-6 font-medium">
      <NuxtLink to="/employee/dashboard" class="hover:text-primary-900 transition"
        >My Dashboard</NuxtLink
      >
      <NuxtLink to="/jobs" class="hover:text-primary-900 transition">Browse Jobs</NuxtLink>
      <NuxtLink to="/employee/profile" class="hover:text-primary-900 transition"
        >Profile Settings</NuxtLink
      >
      <NuxtLink to="/employee/resume-builder" class="hover:text-primary-900 transition"
        >Resume Builder</NuxtLink
      >
    </div>
  </div>
</template>

<script setup lang="ts">
import { useComponentSettings } from '~/composables/useComponentSettings';

const { isVisible, containerStyle } = useComponentSettings('navigation', {
  heading_text: 'Navigation',
  subheading_text: 'Quick Links',
  bg_color: '#fafaf9',
  heading_color: '#1c1917',
  subheading_color: '#57534e',
});
</script>
