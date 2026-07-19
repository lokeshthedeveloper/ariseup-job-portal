<template>
  <div class="bg-white border border-gray-150 rounded-2xl p-8 shadow-md font-serif" v-if="isVisible" :style="containerStyle">
    <div class="mb-8 border-b border-gray-100 pb-6">
      <h2 class="text-3xl font-bold text-primary-900 mb-2">Candidate Workspace</h2>
      <p class="text-gray-500 text-sm font-sans" :style="subheadingStyle">Manage application timelines and search records</p>
    </div>
    <slot />
  </div>
</template>

<script setup lang="ts">
import { useComponentSettings } from '~/composables/useComponentSettings';

const {isVisible, headingText, subheadingText, textColor, containerStyle, headingStyle, subheadingStyle, buttonStyle} = useComponentSettings('employee-dashboard', {
  heading_text: 'Candidate Dashboard',
  subheading_text: 'Manage your applications, saved jobs, and profile',
  button_text: 'Update Profile',
  bg_color: '#fafaf9',
  heading_color: '#1c1917',
  subheading_color: '#57534e'
});

// Employee Dashboard layout wrapper for classic theme
</script>
