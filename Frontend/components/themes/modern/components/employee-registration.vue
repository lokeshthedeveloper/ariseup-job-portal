<template>
  <section class="relative overflow-hidden bg-slate-50" v-if="isVisible" :style="containerStyle">
    <div
      class="absolute inset-0 bg-[radial-gradient(circle_at_top_left,_rgba(59,130,246,0.14),_transparent_38%),radial-gradient(circle_at_bottom_right,_rgba(14,165,233,0.12),_transparent_36%)]"
    />
    <div
      class="relative mx-auto grid min-h-[calc(100vh-10rem)] max-w-7xl gap-10 px-6 py-14 lg:grid-cols-[1.05fr_0.95fr] lg:px-10"
    >
      <div class="flex flex-col justify-center">
        <span
          class="mb-4 inline-flex w-fit items-center rounded-full bg-white/90 px-4 py-1 text-xs font-semibold uppercase tracking-[0.28em] text-sky-700 shadow-sm"
        >
          Employee Portal
        </span>
        <h1 class="max-w-xl text-4xl font-bold tracking-tight text-slate-900 md:text-5xl">
          {{ headingText || title }}
        </h1>
        <p class="mt-5 max-w-2xl text-lg leading-8 text-slate-600" :style="subheadingStyle">
          {{ subheadingText || subtitle }}
        </p>

        <div class="mt-8 grid gap-4 sm:grid-cols-2">
          <div
            class="rounded-3xl border border-white/80 bg-white/90 p-5 shadow-lg shadow-sky-100/70"
          >
            <p class="text-sm font-semibold text-slate-500" :style="subheadingStyle">Portal</p>
            <p class="mt-2 text-xl font-semibold text-slate-900" :style="subheadingStyle">
              {{ company?.name || 'Your company' }}
            </p>
          </div>
          <div
            class="rounded-3xl border border-slate-200 bg-slate-900 p-5 text-white shadow-xl shadow-slate-900/10"
          >
            <p class="text-sm font-semibold text-slate-300" :style="subheadingStyle">Experience</p>
            <p class="mt-2 text-xl font-semibold" :style="subheadingStyle">
              Branded access on your domain
            </p>
          </div>
        </div>
      </div>

      <div class="flex items-center justify-center">
        <div
          class="w-full max-w-xl rounded-[2rem] border border-white/80 bg-white/95 p-6 shadow-2xl shadow-sky-100/60 backdrop-blur md:p-8"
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
  bg_color: '#f8fafc',
  heading_color: '#0f172a',
  subheading_color: '#64748b',
  button_bg_color: '#6366f1',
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
