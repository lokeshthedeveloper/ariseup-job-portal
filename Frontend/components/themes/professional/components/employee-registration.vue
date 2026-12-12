<template>
  <section class="bg-[#f4f1ea]" v-if="isVisible" :style="containerStyle">
    <div
      class="mx-auto grid min-h-[calc(100vh-8rem)] max-w-7xl gap-10 px-6 py-14 lg:grid-cols-[0.95fr_1.05fr] lg:px-10"
    >
      <div class="rounded-[2.25rem] bg-[#17324d] p-8 text-white shadow-2xl shadow-[#17324d]/20">
        <p class="text-xs uppercase tracking-[0.34em] text-[#d7e5f2]" :style="subheadingStyle">
          Curated Access
        </p>
        <h1 class="mt-6 text-4xl font-semibold leading-tight">{{ headingText || title }}</h1>
        <p class="mt-5 text-lg leading-8 text-[#d7e5f2]" :style="subheadingStyle">
          {{ subheadingText || subtitle }}
        </p>

        <div class="mt-10 space-y-4">
          <div class="rounded-2xl bg-white/10 p-5">
            <p class="text-sm text-[#d7e5f2]" :style="subheadingStyle">Company portal</p>
            <p class="mt-2 text-xl font-semibold" :style="subheadingStyle">
              {{ company?.name || 'Your company' }}
            </p>
          </div>
          <div class="rounded-2xl border border-white/15 p-5">
            <p class="text-sm text-[#d7e5f2]" :style="subheadingStyle">Experience</p>
            <p class="mt-2 text-xl font-semibold" :style="subheadingStyle">
              Editorial, premium and structured
            </p>
          </div>
        </div>
      </div>

      <div class="flex items-center justify-center">
        <div
          class="w-full max-w-xl rounded-[2.25rem] bg-white p-6 shadow-2xl shadow-[#17324d]/10 md:p-8"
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
