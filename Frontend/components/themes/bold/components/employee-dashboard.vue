<template>
  <div
    class="bg-white border-4 border-primary-500 p-8 shadow-[8px_8px_0px_0px_rgba(var(--color-secondary-500),1)]"
    v-if="isVisible"
    :style="containerStyle"
  >
    <div class="mb-8 border-b-2 border-primary-500 pb-6">
      <h2
        class="text-3xl font-black uppercase tracking-wider mb-2 text-primary-700"
        :style="headingStyle"
      >
        {{ headingText || title }}
      </h2>
      <p class="text-secondary-600 font-bold uppercase text-xs" :style="subheadingStyle">
        {{ subheadingText || subtitle }}
      </p>
    </div>
    <slot />
  </div>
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
    default: 'Candidate Dashboard',
  },
  subtitle: {
    type: String,
    default: 'Manage your applications, saved jobs, and profile',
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
} = useComponentSettings('employee-dashboard', {
  heading_text: 'Candidate Dashboard',
  subheading_text: 'Manage your applications, saved jobs, and profile',
  button_text: 'Update Profile',
  bg_color: '#ffffff',
  heading_color: '#0f172a',
  subheading_color: '#334155',
});
</script>
