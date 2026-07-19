<template>
  <div class="max-w-md w-full bg-white border border-gray-150 rounded-2xl p-8 shadow-md font-serif" v-if="isVisible" :style="containerStyle">
    <div class="text-center mb-8">
      <h2 class="text-3xl font-bold text-primary-900 mb-2">Create Account</h2>
      <p class="text-gray-500 text-sm font-sans" :style="subheadingStyle">Submit your candidate details to get started</p>
    </div>
    <slot />
  </div>
</template>

<script setup lang="ts">
import { useComponentSettings } from '~/composables/useComponentSettings';

const {isVisible, headingText, subheadingText, textColor, containerStyle, headingStyle, subheadingStyle, buttonStyle} = useComponentSettings('employee-registration', {
  heading_text: 'Candidate Registration',
  subheading_text: 'Join our platform and unlock top job opportunities',
  button_text: 'Create Account',
  bg_color: '#fafaf9',
  heading_color: '#1c1917',
  subheading_color: '#57534e',
  button_bg_color: '#b45309',
  button_text_color: '#ffffff'
});

// Employee Registration wrapper for classic theme
</script>
