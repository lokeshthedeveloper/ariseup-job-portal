<template>
  <section
    v-if="isVisible"
    class="bg-gradient-to-br from-primary-50/60 via-white to-secondary-50/60 text-slate-900 py-10"
    :class="sectionFrameClass"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-6']">
      <div
        class="rounded-[2rem] bg-gradient-to-r from-primary-600 via-secondary-600 to-slate-900 p-7 text-white shadow-xl flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between"
      >
        <div>
          <span
            class="inline-block px-3.5 py-1 rounded-full bg-white/15 text-xs font-bold uppercase tracking-widest"
          >
            {{ headingText || 'Talent Studio' }}
          </span>
          <h1 class="mt-2 text-3xl font-extrabold" :style="headingStyle">
            {{ employee?.fullname || 'Creative Workspace' }}
          </h1>
          <p class="mt-1 text-sm text-white/80" :style="subheadingStyle">
            {{ subheadingText || `${company?.name || 'Portal'} career hub` }}
          </p>
        </div>
        <div class="rounded-2xl bg-white/15 backdrop-blur-xs px-5 py-3 text-sm">
          <span class="text-xs text-white/75 block">Email</span>
          <span class="font-bold">{{ employee?.email }}</span>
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
            getCardVariantClass(cardStyle, 'creative'),
            sidebarPosition === 'right' ? 'lg:order-2' : '',
          ]"
        >
          <p class="text-xs font-extrabold uppercase tracking-wider text-secondary-600">
            Studio Navigation
          </p>
          <nav
            class="flex gap-1.5"
            :class="navStyle === 'tabs' || sidebarPosition === 'top' ? 'flex-wrap' : 'flex-col'"
          >
            <NuxtLink
              to="/employee/dashboard"
              class="px-3.5 py-2 rounded-2xl text-xs font-bold text-slate-700 hover:bg-gradient-to-r hover:from-primary-600 hover:to-secondary-600 hover:text-white transition"
            >
              Overview
            </NuxtLink>
            <NuxtLink
              to="/employee/profile"
              class="px-3.5 py-2 rounded-2xl text-xs font-bold text-slate-700 hover:bg-gradient-to-r hover:from-primary-600 hover:to-secondary-600 hover:text-white transition"
            >
              Profile Studio
            </NuxtLink>
            <NuxtLink
              to="/employee/resume-builder"
              class="px-3.5 py-2 rounded-2xl text-xs font-bold text-slate-700 hover:bg-gradient-to-r hover:from-primary-600 hover:to-secondary-600 hover:text-white transition"
            >
              Resume Builder
            </NuxtLink>
            <NuxtLink
              to="/jobs"
              class="px-3.5 py-2 rounded-2xl text-xs font-bold text-slate-700 hover:bg-gradient-to-r hover:from-primary-600 hover:to-secondary-600 hover:text-white transition"
            >
              Explore Jobs
            </NuxtLink>
          </nav>
        </aside>

        <div class="space-y-6 min-w-0">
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
  heading_text: 'Candidate Studio',
  subheading_text: 'Showcase your profile and monitor active conversations.',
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
