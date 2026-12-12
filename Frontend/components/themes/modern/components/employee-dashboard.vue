<template>
  <section class="bg-slate-50" v-if="isVisible" :style="containerStyle">
    <div class="mx-auto max-w-7xl px-6 py-10 lg:px-10">
      <div
        class="rounded-[2rem] bg-gradient-to-r from-slate-900 via-sky-900 to-cyan-700 p-8 text-white shadow-2xl shadow-sky-200/50"
      >
        <p class="text-sm uppercase tracking-[0.3em] text-cyan-100" :style="subheadingStyle">
          Welcome back
        </p>
        <div class="mt-4 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
          <div>
            <h1 class="text-4xl font-semibold">{{ employee?.fullname }}</h1>
            <p class="mt-2 text-base text-sky-100" :style="subheadingStyle">
              {{ company?.name }} employee workspace on your branded portal.
            </p>
          </div>
          <div class="rounded-2xl bg-white/12 px-5 py-4 backdrop-blur">
            <p class="text-xs uppercase tracking-[0.24em] text-sky-100" :style="subheadingStyle">
              Account email
            </p>
            <p class="mt-2 text-lg font-medium" :style="subheadingStyle">{{ employee?.email }}</p>
          </div>
        </div>
      </div>

      <div class="mt-8 grid gap-6 lg:grid-cols-[280px_1fr]">
        <aside
          class="rounded-[1.75rem] border border-slate-200 bg-white p-6 shadow-lg shadow-slate-200/70"
        >
          <p
            class="text-sm font-semibold uppercase tracking-[0.24em] text-slate-500"
            :style="subheadingStyle"
          >
            Profile
          </p>
          <div class="mt-6 space-y-4">
            <div class="rounded-2xl bg-slate-100 p-4">
              <p class="text-xs uppercase tracking-[0.2em] text-slate-500" :style="subheadingStyle">
                Mobile
              </p>
              <p class="mt-2 text-sm font-medium text-slate-900" :style="subheadingStyle">
                {{ employee?.mobile_number }}
              </p>
            </div>
            <div class="rounded-2xl bg-sky-50 p-4">
              <p class="text-xs uppercase tracking-[0.2em] text-sky-700" :style="subheadingStyle">
                Website
              </p>
              <p class="mt-2 break-all text-sm font-medium text-slate-900" :style="subheadingStyle">
                {{ company?.website || 'Not available' }}
              </p>
            </div>
          </div>
        </aside>

        <div class="space-y-6">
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
} = useComponentSettings('employee-dashboard', {
  heading_text: 'Candidate Dashboard',
  subheading_text: 'Manage your applications, saved jobs, and profile',
  button_text: 'Update Profile',
  bg_color: '#f8fafc',
  heading_color: '#0f172a',
  subheading_color: '#64748b',
});

defineProps<{
  company?: {
    name?: string | null;
    website?: string | null;
  } | null;
  employee?: {
    fullname?: string | null;
    email?: string | null;
    mobile_number?: string | null;
  } | null;
}>();
</script>
