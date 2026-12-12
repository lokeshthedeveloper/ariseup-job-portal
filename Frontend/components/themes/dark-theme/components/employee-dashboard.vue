<template>
  <section
    v-if="isVisible"
    class="bg-slate-950 text-slate-100 py-10"
    :class="sectionFrameClass"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-6']">
      <div
        class="rounded-2xl bg-slate-900 border border-slate-800 p-7 shadow-2xl relative overflow-hidden"
      >
        <div
          class="pointer-events-none absolute -top-20 -right-20 w-72 h-72 rounded-full bg-primary-600/20 blur-3xl"
        />
        <div class="relative z-10 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
          <div>
            <span class="text-xs font-bold uppercase tracking-widest text-primary-400">
              {{ headingText || 'Command Center' }}
            </span>
            <h1 class="mt-2 text-3xl font-bold text-white" :style="headingStyle">
              {{ employee?.fullname || 'Candidate Workspace' }}
            </h1>
            <p class="mt-1 text-sm text-slate-400" :style="subheadingStyle">
              {{ subheadingText || `${company?.name || 'Portal'} active career console` }}
            </p>
          </div>
          <div class="rounded-xl bg-slate-950 border border-slate-800 px-4 py-3 text-sm">
            <span class="text-[11px] uppercase tracking-wider text-slate-400 block">Email</span>
            <span class="font-medium text-white">{{ employee?.email || 'Authenticated' }}</span>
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
            getCardVariantClass(cardStyle, 'dark-theme'),
            sidebarPosition === 'right' ? 'lg:order-2' : '',
          ]"
        >
          <p class="text-xs font-bold uppercase tracking-widest text-primary-400">Navigation</p>
          <nav
            class="flex gap-1.5"
            :class="navStyle === 'tabs' || sidebarPosition === 'top' ? 'flex-wrap' : 'flex-col'"
          >
            <NuxtLink
              to="/employee/dashboard"
              class="px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-200 bg-slate-950 border border-slate-800 hover:border-primary-500 transition"
            >
              Overview
            </NuxtLink>
            <NuxtLink
              to="/employee/profile"
              class="px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-200 bg-slate-950 border border-slate-800 hover:border-primary-500 transition"
            >
              Profile Settings
            </NuxtLink>
            <NuxtLink
              to="/employee/resume-builder"
              class="px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-200 bg-slate-950 border border-slate-800 hover:border-primary-500 transition"
            >
              Resume Builder
            </NuxtLink>
            <NuxtLink
              to="/jobs"
              class="px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-200 bg-slate-950 border border-slate-800 hover:border-primary-500 transition"
            >
              Search Openings
            </NuxtLink>
          </nav>
          <div
            v-if="employee?.mobile_number"
            class="pt-3 border-t border-slate-800 text-xs text-slate-400"
          >
            Mobile: <span class="text-slate-200">{{ employee.mobile_number }}</span>
          </div>
        </aside>

        <div class="space-y-6 min-w-0 text-slate-900">
          <slot />
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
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
  heading_text: 'Candidate Console',
  subheading_text: 'Active applications, scheduled interviews, and verified credentials.',
});

defineProps<{
  company?: { name?: string | null; website?: string | null } | null;
  employee?: {
    fullname?: string | null;
    email?: string | null;
    mobile_number?: string | null;
  } | null;
}>();
</script>
