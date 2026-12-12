<template>
  <section
    v-if="isVisible"
    class="bg-sky-50/40 text-slate-800 py-10"
    :class="sectionFrameClass"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-6']">
      <div
        class="rounded-[2rem] bg-white border border-slate-100 p-7 shadow-xs flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between"
      >
        <div>
          <span
            class="inline-block px-3.5 py-1 rounded-full bg-primary-50 text-primary-600 text-xs font-medium"
          >
            {{ headingText || 'Candidate Studio' }}
          </span>
          <h1 class="mt-2 text-3xl font-semibold text-slate-800" :style="headingStyle">
            {{ employee?.fullname || 'Welcome Back' }}
          </h1>
          <p class="mt-1 text-sm text-slate-500" :style="subheadingStyle">
            {{ subheadingText || `${company?.name || 'Portal'} member dashboard` }}
          </p>
        </div>
        <div class="rounded-2xl bg-sky-50/70 border border-sky-100 px-5 py-3 text-xs">
          <span class="text-slate-400 block">Signed In</span>
          <span class="font-semibold text-slate-800">{{ employee?.email }}</span>
        </div>
      </div>

      <div
        class="grid gap-6"
        :class="
          sidebarPosition === 'top'
            ? 'grid-cols-1'
            : sidebarPosition === 'right'
              ? 'lg:grid-cols-[1fr_270px]'
              : 'lg:grid-cols-[270px_1fr]'
        "
      >
        <aside
          class="p-5 space-y-4"
          :class="[
            getCardVariantClass(cardStyle, 'light-theme'),
            sidebarPosition === 'right' ? 'lg:order-2' : '',
          ]"
        >
          <p class="text-xs font-semibold text-slate-400 px-2">Menu</p>
          <nav
            class="flex gap-1.5"
            :class="navStyle === 'tabs' || sidebarPosition === 'top' ? 'flex-wrap' : 'flex-col'"
          >
            <NuxtLink
              to="/employee/dashboard"
              class="px-4 py-2 rounded-full text-xs font-medium text-slate-700 hover:bg-primary-50 hover:text-primary-600 transition"
            >
              Dashboard
            </NuxtLink>
            <NuxtLink
              to="/employee/profile"
              class="px-4 py-2 rounded-full text-xs font-medium text-slate-700 hover:bg-primary-50 hover:text-primary-600 transition"
            >
              Profile
            </NuxtLink>
            <NuxtLink
              to="/employee/resume-builder"
              class="px-4 py-2 rounded-full text-xs font-medium text-slate-700 hover:bg-primary-50 hover:text-primary-600 transition"
            >
              Resume Builder
            </NuxtLink>
            <NuxtLink
              to="/jobs"
              class="px-4 py-2 rounded-full text-xs font-medium text-slate-700 hover:bg-primary-50 hover:text-primary-600 transition"
            >
              Browse Jobs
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
  heading_text: 'Candidate Dashboard',
  subheading_text: 'A calm overview of your saved roles, profile, and progress.',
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
