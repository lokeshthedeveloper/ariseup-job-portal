<template>
  <section
    class="bg-gradient-to-br from-primary-50 via-white to-cyan-50"
    v-if="isVisible"
    :style="containerStyle"
  >
    <div
      class="mx-auto grid min-h-[calc(100vh-8rem)] max-w-7xl gap-10 px-6 py-14 lg:grid-cols-[1fr_1fr] lg:px-10"
    >
      <div class="flex items-center">
        <div>
          <p
            class="text-xs font-semibold uppercase tracking-[0.3em] text-primary-600"
            :style="subheadingStyle"
          >
            Candidate Access
          </p>
          <h1 class="mt-5 text-4xl font-bold tracking-tight text-slate-900 md:text-5xl">
            {{ headingText || title }}
          </h1>
          <p class="mt-5 max-w-xl text-lg leading-8 text-slate-600" :style="subheadingStyle">
            {{ subheadingText || subtitle }}
          </p>
          <div class="mt-8 rounded-[1.75rem] bg-white px-6 py-5 shadow-lg shadow-primary-100/70">
            <p class="text-sm text-slate-500" :style="subheadingStyle">Portal</p>
            <p class="mt-2 text-xl font-semibold text-slate-900" :style="subheadingStyle">
              {{ company?.name || 'Your company' }}
            </p>
          </div>
        </div>
      </div>

      <div class="relative flex items-center justify-center">
        <div
          class="absolute inset-8 rounded-[2rem] bg-gradient-to-r from-primary-600 to-cyan-500 blur-3xl opacity-15"
        />
        <div
          class="relative w-full max-w-lg rounded-[2rem] bg-white p-6 shadow-2xl shadow-primary-200/70 md:p-8"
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
  bg_color: '#faf5ff',
  heading_color: '#581c87',
  subheading_color: '#7e22ce',
  button_bg_color: '#9333ea',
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
