<template>
  <div
    class="bg-white text-slate-800 p-4 font-black uppercase text-center border-b-4 border-secondary-500 shadow-sm text-xs"
    v-if="isVisible"
    :style="containerStyle"
  >
    <div class="container mx-auto flex flex-wrap justify-center gap-6">
      <NuxtLink to="/employee/dashboard" class="hover:text-primary-600 transition"
        >Dashboard</NuxtLink
      >
      <NuxtLink to="/jobs" class="hover:text-primary-600 transition">Browse Jobs</NuxtLink>
      <NuxtLink to="/employee/profile" class="hover:text-primary-600 transition"
        >My Profile</NuxtLink
      >
      <NuxtLink to="/employee/resume-builder" class="hover:text-primary-600 transition"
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
  bg_color: '#ffffff',
  heading_color: '#0f172a',
  subheading_color: '#334155',
});
</script>
