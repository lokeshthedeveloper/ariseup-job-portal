<template>
  <section class="bg-[#eef2f7]" v-if="isVisible" :style="containerStyle">
    <div
      class="mx-auto grid min-h-[calc(100vh-8rem)] max-w-7xl gap-10 px-6 py-14 lg:grid-cols-[1fr_0.95fr] lg:px-10"
    >
      <div class="flex items-center">
        <div>
          <p
            class="text-xs font-semibold uppercase tracking-[0.3em] text-[#0f4c81]"
            :style="subheadingStyle"
          >
            Corporate Access
          </p>
          <h1 class="mt-5 text-4xl font-bold tracking-tight text-slate-900 md:text-5xl">
            {{ headingText || title }}
          </h1>
          <p class="mt-5 max-w-2xl text-lg leading-8 text-slate-600" :style="subheadingStyle">
            {{ subheadingText || subtitle }}
          </p>
          <div
            class="mt-8 rounded-[1.5rem] bg-[#0f4c81] px-6 py-5 text-white shadow-xl shadow-[#0f4c81]/20"
          >
            <p class="text-sm text-secondary-100" :style="subheadingStyle">Portal</p>
            <p class="mt-2 text-xl font-semibold" :style="subheadingStyle">
              {{ company?.name || 'Your company' }}
            </p>
          </div>
        </div>
      </div>

      <div class="flex items-center justify-center">
        <div
          class="w-full max-w-xl rounded-[2rem] bg-white p-6 shadow-2xl shadow-slate-300/40 md:p-8"
        >
          <slot />
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { useComponentSettings } from '~/composables/useComponentSettings';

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
  bg_color: '#eef2f7',
  heading_color: '#1e3a8a',
  subheading_color: '#475569',
  button_bg_color: '#1d4ed8',
  button_text_color: '#ffffff',
});

defineProps<{
  company?: {
    name?: string | null;
  } | null;
  title: string;
  subtitle: string;
}>();
</script>
