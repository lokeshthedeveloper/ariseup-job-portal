<template>
  <section class="bg-slate-950 text-white" v-if="isVisible" :style="containerStyle">
    <div
      class="mx-auto grid min-h-[calc(100vh-8rem)] max-w-7xl gap-10 px-6 py-14 lg:grid-cols-[0.92fr_1.08fr] lg:px-10"
    >
      <div
        class="rounded-[2rem] border border-white/10 bg-white/5 p-8 shadow-2xl shadow-cyan-950/40 backdrop-blur"
      >
        <p class="text-xs uppercase tracking-[0.34em] text-cyan-300" :style="subheadingStyle">
          Employee Access
        </p>
        <h1 class="mt-6 text-4xl font-semibold leading-tight text-white">
          {{ headingText || title }}
        </h1>
        <p class="mt-5 text-lg leading-8 text-slate-300" :style="subheadingStyle">
          {{ subheadingText || subtitle }}
        </p>

        <div class="mt-10 space-y-4">
          <div class="rounded-2xl border border-white/10 bg-slate-900/80 p-5">
            <p class="text-sm text-slate-400" :style="subheadingStyle">Portal</p>
            <p class="mt-2 text-xl font-semibold text-white" :style="subheadingStyle">
              {{ company?.name || 'Your company' }}
            </p>
          </div>
          <div class="rounded-2xl border border-cyan-400/20 bg-cyan-400/10 p-5 text-cyan-50">
            <p class="text-sm text-cyan-200" :style="subheadingStyle">Layout style</p>
            <p class="mt-2 text-xl font-semibold" :style="subheadingStyle">
              Bold, focused and domain-first
            </p>
          </div>
        </div>
      </div>

      <div class="flex items-center justify-center">
        <div
          class="w-full max-w-2xl rounded-[2rem] border border-white/10 bg-white p-6 shadow-[0_24px_80px_rgba(34,211,238,0.18)] backdrop-blur md:p-8"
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
  bg_color: '#0f172a',
  heading_color: '#ffffff',
  subheading_color: '#94a3b8',
  button_bg_color: '#4f46e5',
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
