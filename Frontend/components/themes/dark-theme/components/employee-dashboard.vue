<template>
  <section class="min-h-screen bg-slate-950 text-white" v-if="isVisible" :style="containerStyle">
    <div class="mx-auto max-w-7xl px-6 py-10 lg:px-10">
      <div class="grid gap-6 lg:grid-cols-[320px_1fr]">
        <aside
          class="rounded-[2rem] border border-white/10 bg-white/5 p-6 shadow-2xl shadow-cyan-950/30 backdrop-blur"
        >
          <p class="text-xs uppercase tracking-[0.3em] text-cyan-300" :style="subheadingStyle">
            Employee Portal
          </p>
          <h1 class="mt-4 text-3xl font-semibold">{{ employee?.fullname }}</h1>
          <p class="mt-3 text-slate-300" :style="subheadingStyle">{{ company?.name }}</p>

          <div class="mt-8 space-y-4">
            <div class="rounded-2xl bg-slate-900/80 p-4">
              <p class="text-xs uppercase tracking-[0.2em] text-slate-500" :style="subheadingStyle">
                Email
              </p>
              <p class="mt-2 text-sm text-slate-100" :style="subheadingStyle">
                {{ employee?.email }}
              </p>
            </div>
            <div class="rounded-2xl bg-slate-900/80 p-4">
              <p class="text-xs uppercase tracking-[0.2em] text-slate-500" :style="subheadingStyle">
                Mobile
              </p>
              <p class="mt-2 text-sm text-slate-100" :style="subheadingStyle">
                {{ employee?.mobile_number }}
              </p>
            </div>
          </div>
        </aside>

        <div
          class="space-y-6 rounded-[2rem] border border-white/10 bg-slate-900/80 p-6 shadow-[0_24px_80px_rgba(15,23,42,0.65)]"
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
} = useComponentSettings('employee-dashboard', {
  heading_text: 'Candidate Dashboard',
  subheading_text: 'Manage your applications, saved jobs, and profile',
  button_text: 'Update Profile',
  bg_color: '#020617',
  heading_color: '#ffffff',
  subheading_color: '#94a3b8',
});

defineProps<{
  company?: {
    name?: string | null;
  } | null;
  employee?: {
    fullname?: string | null;
    email?: string | null;
    mobile_number?: string | null;
  } | null;
}>();
</script>
