<template>
  <div class="bg-gray-50 border-b border-gray-150 py-3 text-sm font-sans font-medium text-gray-600" v-if="isVisible" :style="containerStyle">
    <div class="container mx-auto flex justify-center space-x-8">
      <NuxtLink to="/" class="hover:text-primary-900 transition">My Dashboard</NuxtLink>
      <NuxtLink to="/jobs" class="hover:text-primary-900 transition">Job Applications</NuxtLink>
      <NuxtLink to="/companies" class="hover:text-primary-900 transition">Starred Listings</NuxtLink>
      <NuxtLink to="/about" class="hover:text-primary-900 transition">Account Settings</NuxtLink>
    </div>
  </div>
</template>

<script setup lang="ts">
import { useComponentSettings } from '~/composables/useComponentSettings';

const {isVisible, headingText, subheadingText, textColor, containerStyle, headingStyle, subheadingStyle, buttonStyle} = useComponentSettings('navigation', {
  heading_text: 'Navigation',
  subheading_text: 'Quick Links',
  bg_color: '#fafaf9',
  heading_color: '#1c1917',
  subheading_color: '#57534e'
});

// Navigation for classic theme
</script>
