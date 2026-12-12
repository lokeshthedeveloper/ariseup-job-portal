<template>
  <section class="bg-white" v-if="isVisible" :style="containerStyle">
    <div
      class="mx-auto grid min-h-[calc(100vh-8rem)] max-w-7xl gap-12 px-6 py-14 lg:grid-cols-[1.1fr_0.9fr] lg:px-10"
    >
      <div class="flex items-center">
        <div>
          <p
            class="text-xs font-semibold uppercase tracking-[0.3em] text-amber-600"
            :style="subheadingStyle"
          >
            Employee Portal
          </p>
          <h1 class="mt-5 text-4xl font-bold tracking-tight text-slate-900 md:text-5xl">
            {{ headingText || title }}
          </h1>
          <p class="mt-5 max-w-2xl text-lg leading-8 text-slate-600" :style="subheadingStyle">
            {{ subheadingText || subtitle }}
          </p>

          <div class="mt-8 flex flex-wrap gap-4">
            <div
              class="rounded-full border border-slate-200 px-5 py-3 text-sm font-medium text-slate-700"
            >
              {{ company?.name || 'Your company' }}
            </div>
            <div class="rounded-full bg-amber-100 px-5 py-3 text-sm font-medium text-amber-800">
              Clean onboarding layout
            </div>
          </div>
        </div>
      </div>

      <div class="flex items-center justify-center">
        <div
          class="w-full max-w-xl rounded-[2rem] border border-slate-200 bg-slate-50 p-6 shadow-xl shadow-slate-200/70 md:p-8"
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
  bg_color: '#ffffff',
  heading_color: '#0f172a',
  subheading_color: '#475569',
  button_bg_color: '#0284c7',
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
