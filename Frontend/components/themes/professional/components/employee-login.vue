<template>
  <section class="bg-[#f4f1ea]" v-if="isVisible" :style="containerStyle">
    <div
      class="mx-auto grid min-h-[calc(100vh-8rem)] max-w-7xl gap-10 px-6 py-14 lg:grid-cols-[0.92fr_1.08fr] lg:px-10"
    >
      <div class="rounded-[2.25rem] bg-[#17324d] p-8 text-white shadow-2xl shadow-[#17324d]/20">
        <p class="text-xs uppercase tracking-[0.34em] text-[#d7e5f2]" :style="subheadingStyle">
          Employee Login
        </p>
        <h1 class="mt-6 text-4xl font-semibold leading-tight">{{ headingText || title }}</h1>
        <p class="mt-5 text-lg leading-8 text-[#d7e5f2]" :style="subheadingStyle">
          {{ subheadingText || subtitle }}
        </p>
        <div class="mt-8 rounded-2xl bg-white/10 p-5">
          <p class="text-sm text-[#d7e5f2]" :style="subheadingStyle">Active portal</p>
          <p class="mt-2 text-xl font-semibold" :style="subheadingStyle">
            {{ company?.name || 'Your company' }}
          </p>
        </div>
      </div>

      <div class="flex items-center justify-center">
        <div
          class="w-full max-w-lg rounded-[2.25rem] bg-white p-6 shadow-2xl shadow-[#17324d]/10 md:p-8"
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
