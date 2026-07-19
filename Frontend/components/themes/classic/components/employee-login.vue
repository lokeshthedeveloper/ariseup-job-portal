<template>
  <div class="max-w-md w-full bg-white border border-gray-150 rounded-2xl p-8 shadow-md font-serif" v-if="isVisible" :style="containerStyle">
    <div class="text-center mb-8">
      <h2 class="text-3xl font-bold text-primary-900 mb-2">Candidate Login</h2>
      <p class="text-gray-500 text-sm font-sans" :style="subheadingStyle">Please enter your credentials to enter the portal</p>
    </div>
    <slot />
  </div>
</template>

<script setup lang="ts">
import { useComponentSettings } from '~/composables/useComponentSettings';

const {isVisible, headingText, subheadingText, textColor, containerStyle, headingStyle, subheadingStyle, buttonStyle} = useComponentSettings('employee-login', {
  heading_text: 'Candidate Sign In',
  subheading_text: 'Enter your credentials to access your account',
  button_text: 'Sign In',
  bg_color: '#fafaf9',
  heading_color: '#1c1917',
  subheading_color: '#57534e',
  button_bg_color: '#b45309',
  button_text_color: '#ffffff'
});

// Employee Login wrapper for classic theme
</script>
