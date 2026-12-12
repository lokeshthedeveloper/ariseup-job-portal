<template>
  <section
    class="bg-gradient-to-b from-amber-50 via-white to-white"
    v-if="isVisible"
    :style="containerStyle"
  >
    <div class="mx-auto max-w-7xl px-6 py-10 lg:px-10">
      <div
        class="rounded-[2rem] border border-amber-200 bg-white p-8 shadow-xl shadow-amber-100/70"
      >
        <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
          <div>
            <p class="text-xs uppercase tracking-[0.3em] text-amber-600" :style="subheadingStyle">
              Employee Dashboard
            </p>
            <h1 class="mt-4 text-4xl font-semibold text-slate-900">{{ employee?.fullname }}</h1>
            <p class="mt-2 text-slate-600" :style="subheadingStyle">{{ company?.name }}</p>
          </div>
          <div class="rounded-2xl bg-amber-50 px-5 py-4">
            <p class="text-xs uppercase tracking-[0.2em] text-amber-600" :style="subheadingStyle">
              Contact
            </p>
            <p class="mt-2 text-sm font-medium text-slate-900" :style="subheadingStyle">
              {{ employee?.mobile_number }}
            </p>
          </div>
        </div>
      </div>

      <div class="mt-8 space-y-6">
        <slot />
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
} = useComponentSettings('employee-dashboard', {
  heading_text: 'Candidate Dashboard',
  subheading_text: 'Manage your applications, saved jobs, and profile',
  button_text: 'Update Profile',
  bg_color: '#f8fafc',
  heading_color: '#0f172a',
  subheading_color: '#475569',
});

defineProps<{
  company?: {
    name?: string | null;
  } | null;
  employee?: {
    fullname?: string | null;
    mobile_number?: string | null;
  } | null;
}>();
</script>
