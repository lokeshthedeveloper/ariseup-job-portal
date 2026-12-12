<template>
  <section
    class="min-h-[calc(100vh-10rem)] flex items-center justify-center py-12 px-4"
    v-if="isVisible"
    :style="containerStyle"
  >
    <div
      class="max-w-2xl w-full bg-white border border-gray-200 rounded-2xl p-8 shadow-md font-serif"
    >
      <div class="text-center mb-8">
        <p class="text-xs font-sans uppercase tracking-widest text-primary-600 mb-2">
          {{ company?.name || 'Portal' }}
        </p>
        <h2 class="text-3xl font-bold text-primary-900 mb-2" :style="headingStyle">
          {{ headingText || title }}
        </h2>
        <p class="text-gray-500 text-sm font-sans" :style="subheadingStyle">
          {{ subheadingText || subtitle }}
        </p>
      </div>
      <slot />
    </div>
  </section>
</template>

<script setup lang="ts">
import { useComponentSettings } from '~/composables/useComponentSettings';

defineProps({
  company: {
    type: Object,
    default: null,
  },
  title: {
    type: String,
    default: 'Candidate Registration',
  },
  subtitle: {
    type: String,
    default: 'Join our platform and unlock top job opportunities',
  },
});

const {
  isVisible,
  headingText,
  subheadingText,
  textColor,
  containerStyle,
  headingStyle,
  subheadingStyle,
  buttonStyle,
} = useComponentSettings('employee-registration', {
  heading_text: 'Candidate Registration',
  subheading_text: 'Join our platform and unlock top job opportunities',
  button_text: 'Create Account',
  bg_color: '#fafaf9',
  heading_color: '#1c1917',
  subheading_color: '#57534e',
  button_bg_color: '#b45309',
  button_text_color: '#ffffff',
});
</script>
