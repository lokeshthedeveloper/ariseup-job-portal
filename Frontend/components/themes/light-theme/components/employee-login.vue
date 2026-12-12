<template>
  <section
    class="bg-gradient-to-br from-primary-50 via-white to-secondary-50"
    v-if="isVisible"
    :style="containerStyle"
  >
    <div
      class="mx-auto grid min-h-[calc(100vh-8rem)] max-w-7xl gap-12 px-6 py-14 lg:grid-cols-[1fr_1fr] lg:px-10"
    >
      <div class="flex items-center">
        <div>
          <p
            class="text-xs font-semibold uppercase tracking-[0.3em] text-primary-600"
            :style="subheadingStyle"
          >
            Employee Login
          </p>
          <h1 class="mt-5 text-4xl font-bold tracking-tight text-slate-900 md:text-5xl">
            {{ headingText || title }}
          </h1>
          <p class="mt-5 max-w-2xl text-lg leading-8 text-slate-600" :style="subheadingStyle">
            {{ subheadingText || subtitle }}
          </p>
          <div class="mt-8 flex w-fit items-center gap-3 rounded-full bg-white px-5 py-3 shadow-md">
            <span class="h-2.5 w-2.5 rounded-full bg-primary-500" />
            <span class="text-sm font-medium text-slate-700">{{
              company?.name || 'Your company'
            }}</span>
          </div>
        </div>
      </div>

      <div class="flex items-center justify-center">
        <div
          class="w-full max-w-lg rounded-[2rem] border border-primary-100 bg-white p-6 shadow-xl shadow-primary-100/70 md:p-8"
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
} = useComponentSettings('employee-login', {
  heading_text: 'Candidate Sign In',
  subheading_text: 'Enter your credentials to access your account',
  button_text: 'Sign In',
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
