<template>
  <section class="bg-slate-50" v-if="isVisible" :style="containerStyle">
    <div class="mx-auto max-w-7xl px-6 py-10 lg:px-10">
      <div class="rounded-[2rem] bg-white p-8 shadow-xl shadow-slate-200/80">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
          <div>
            <p class="text-xs uppercase tracking-[0.3em] text-primary-600" :style="subheadingStyle">
              Employee Dashboard
            </p>
            <h1 class="mt-4 text-4xl font-semibold text-slate-900">{{ employee?.fullname }}</h1>
            <p class="mt-2 text-slate-600" :style="subheadingStyle">{{ company?.name }}</p>
          </div>
          <div class="rounded-2xl bg-primary-50 px-5 py-4">
            <p class="text-xs uppercase tracking-[0.2em] text-primary-600" :style="subheadingStyle">
              Portal Email
            </p>
            <p class="mt-2 text-sm font-medium text-slate-900" :style="subheadingStyle">
              {{ employee?.email }}
            </p>
          </div>
        </div>
      </div>

      <div class="mt-8">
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
  bg_color: '#f3e8ff',
  heading_color: '#581c87',
  subheading_color: '#7e22ce',
});

defineProps<{
  company?: {
    name?: string | null;
  } | null;
  employee?: {
    fullname?: string | null;
    email?: string | null;
  } | null;
}>();
</script>
