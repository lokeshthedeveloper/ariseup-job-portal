<template>
  <section
    v-if="isVisible"
    class="bg-slate-50 text-slate-900 py-10"
    :class="sectionFrameClass"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-6']">
      <div
        class="rounded-2xl bg-gradient-to-r from-primary-700 via-primary-800 to-secondary-800 p-7 text-white shadow-lg"
      >
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-white/75">
          {{ headingText || 'Candidate Workspace' }}
        </p>
        <div class="mt-3 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
          <div>
            <h1 class="text-3xl font-bold" :style="headingStyle">
              {{ employee?.fullname || 'Welcome Back' }}
            </h1>
            <p class="mt-1 text-sm text-white/80" :style="subheadingStyle">
              {{ subheadingText || `${company?.name || 'Portal'} career workspace` }}
            </p>
          </div>
          <div class="rounded-xl bg-white/10 px-4 py-2.5 text-sm">
            <span class="text-xs text-white/70 block">Account</span>
            <span class="font-medium">{{ employee?.email || 'Authenticated Candidate' }}</span>
          </div>
        </div>
      </div>

      <div
        class="grid gap-6"
        :class="
          sidebarPosition === 'top'
            ? 'grid-cols-1'
            : sidebarPosition === 'right'
              ? 'lg:grid-cols-[1fr_280px]'
              : 'lg:grid-cols-[280px_1fr]'
        "
      >
        <aside
          class="p-5 space-y-4"
          :class="[
            getCardVariantClass(cardStyle, 'default-theme'),
            sidebarPosition === 'right' ? 'lg:order-2' : '',
          ]"
        >
          <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Quick Access</p>
          <nav
            class="flex gap-1.5"
            :class="navStyle === 'tabs' || sidebarPosition === 'top' ? 'flex-wrap' : 'flex-col'"
          >
            <NuxtLink
              to="/employee/dashboard"
              class="px-3 py-2 text-xs font-semibold transition"
              :class="navLinkClass"
            >
              Overview
            </NuxtLink>
            <NuxtLink
              to="/employee/profile"
              class="px-3 py-2 text-xs font-semibold transition"
              :class="navLinkClass"
            >
              Edit Profile
            </NuxtLink>
            <NuxtLink
              to="/employee/resume-builder"
              class="px-3 py-2 text-xs font-semibold transition"
              :class="navLinkClass"
            >
              Resume Builder
            </NuxtLink>
            <NuxtLink
              to="/jobs"
              class="px-3 py-2 text-xs font-semibold transition"
              :class="navLinkClass"
            >
              Find Jobs
            </NuxtLink>
          </nav>
          <div
            v-if="employee?.mobile_number || company?.website"
            class="pt-3 border-t border-slate-100 text-xs space-y-2"
          >
            <p v-if="employee?.mobile_number" class="text-slate-600">
              Mobile: <strong class="text-slate-900">{{ employee.mobile_number }}</strong>
            </p>
            <p v-if="company?.website" class="text-slate-600 truncate">
              Portal: <strong class="text-slate-900">{{ company.website }}</strong>
            </p>
          </div>
        </aside>

        <div class="space-y-6 min-w-0">
          <slot />
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { getCardVariantClass } from '~/utils/themeTokens';

const {
  isVisible,
  headingText,
  subheadingText,
  containerStyle,
  containerClass,
  sectionFrameClass,
  headingStyle,
  subheadingStyle,
  sidebarPosition,
  cardStyle,
  navStyle,
} = useComponentSettings('employee-dashboard', {
  heading_text: 'Candidate Workspace',
  subheading_text: 'Manage your applications, saved jobs, interviews, and resume profile.',
});

defineProps<{
  company?: { name?: string | null; website?: string | null } | null;
  employee?: {
    fullname?: string | null;
    email?: string | null;
    mobile_number?: string | null;
  } | null;
}>();

const navLinkClass = computed(() => {
  if (navStyle.value === 'tabs') {
    return 'border-b-2 border-slate-200 hover:border-primary-600 text-slate-700 hover:text-primary-600';
  }
  if (navStyle.value === 'list') {
    return 'rounded-md text-slate-700 hover:bg-slate-50 hover:text-primary-600';
  }
  return 'rounded-full bg-slate-100 text-slate-700 hover:bg-primary-50 hover:text-primary-700';
});
</script>
