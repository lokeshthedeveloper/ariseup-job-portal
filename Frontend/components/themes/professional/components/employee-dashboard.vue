<template>
  <section class="bg-[#f4f1ea]" v-if="isVisible" :style="containerStyle">
    <div class="mx-auto max-w-7xl px-6 py-10 lg:px-10">
      <div class="grid gap-6 lg:grid-cols-[1fr_280px]">
        <div class="rounded-[2rem] bg-white p-8 shadow-xl shadow-slate-300/35">
          <p class="text-xs uppercase tracking-[0.28em] text-[#7b8794]" :style="subheadingStyle">
            Employee Workspace
          </p>
          <h1 class="mt-4 text-4xl font-semibold text-[#17324d]">{{ employee?.fullname }}</h1>
          <p class="mt-2 text-[#52606d]" :style="subheadingStyle">{{ company?.name }}</p>
          <div class="mt-6">
            <slot />
          </div>
        </div>

        <aside class="rounded-[2rem] bg-[#17324d] p-6 text-white shadow-xl shadow-[#17324d]/20">
          <p class="text-xs uppercase tracking-[0.24em] text-[#d7e5f2]" :style="subheadingStyle">
            Account
          </p>
          <div class="mt-6 space-y-4">
            <div>
              <p class="text-xs uppercase tracking-[0.2em] text-[#9fb3c8]" :style="subheadingStyle">
                Email
              </p>
              <p class="mt-2 text-sm" :style="subheadingStyle">{{ employee?.email }}</p>
            </div>
            <div>
              <p class="text-xs uppercase tracking-[0.2em] text-[#9fb3c8]" :style="subheadingStyle">
                Mobile
              </p>
              <p class="mt-2 text-sm" :style="subheadingStyle">{{ employee?.mobile_number }}</p>
            </div>
          </div>
        </aside>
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
  bg_color: '#f9fafb',
  heading_color: '#111827',
  subheading_color: '#4b5563',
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
