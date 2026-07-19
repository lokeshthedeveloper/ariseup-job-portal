<template>
  <div class="bg-white text-slate-800 p-4 font-black uppercase text-center border-b-4 border-secondary-500 shadow-sm" v-if="isVisible" :style="containerStyle">
    <div class="container mx-auto flex justify-center space-x-6">
      <NuxtLink to="/" class="hover:text-primary-600 transition">Dashboard</NuxtLink>
      <NuxtLink to="/jobs" class="hover:text-primary-600 transition">My Applications</NuxtLink>
      <NuxtLink to="/companies" class="hover:text-primary-600 transition">Saved Jobs</NuxtLink>
      <NuxtLink to="/about" class="hover:text-primary-600 transition">Profile Settings</NuxtLink>
    </div>
  </div>
</template>

<script setup lang="ts">
import { useComponentSettings } from '~/composables/useComponentSettings';

const {isVisible, headingText, subheadingText, textColor, containerStyle, headingStyle, subheadingStyle, buttonStyle} = useComponentSettings('navigation', {
  heading_text: 'Navigation',
  subheading_text: 'Quick Links',
  bg_color: '#ffffff',
  heading_color: '#0f172a',
  subheading_color: '#334155'
});

// Navigation for bold theme
</script>
