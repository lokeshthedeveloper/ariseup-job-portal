<template>
  <section class="relative overflow-hidden bg-slate-100" v-if="isVisible" :style="containerStyle">
    <div
      class="absolute inset-0 bg-[radial-gradient(circle_at_top_right,_rgba(59,130,246,0.14),_transparent_34%),radial-gradient(circle_at_bottom_left,_rgba(14,165,233,0.12),_transparent_36%)]"
    />
    <div
      class="relative mx-auto grid min-h-[calc(100vh-10rem)] max-w-7xl gap-10 px-6 py-14 lg:grid-cols-[0.95fr_1.05fr] lg:px-10"
    >
      <div class="flex items-center">
        <div>
          <span
            class="inline-flex rounded-full bg-white px-4 py-1 text-xs font-semibold uppercase tracking-[0.28em] text-sky-700 shadow-sm"
          >
            Secure Login
          </span>
          <h1 class="mt-5 max-w-xl text-4xl font-bold tracking-tight text-slate-900 md:text-5xl">
            {{ headingText || title }}
          </h1>
          <p class="mt-5 max-w-2xl text-lg leading-8 text-slate-600" :style="subheadingStyle">
            {{ subheadingText || subtitle }}
          </p>
          <div
            class="mt-8 rounded-[1.75rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-sky-100/70"
          >
            <p class="text-sm text-slate-500" :style="subheadingStyle">Portal</p>
            <p class="mt-2 text-xl font-semibold text-slate-900" :style="subheadingStyle">
              {{ company?.name || 'Your company' }}
            </p>
          </div>
        </div>
      </div>

      <div class="flex items-center justify-center">
        <div
          class="w-full max-w-lg rounded-[2rem] border border-white/80 bg-white/95 p-6 shadow-2xl shadow-sky-100/60 backdrop-blur md:p-8"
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
  heading_color: '#111827',
  subheading_color: '#4b5563',
  button_bg_color: '#2563eb',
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
