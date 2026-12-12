<template>
  <section
    v-if="isVisible"
    class="bg-slate-100 text-slate-900 py-10"
    :class="sectionFrameClass"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-6']">
      <div
        class="bg-slate-900 text-white border border-slate-800 border-t-4 border-t-primary-700 p-7 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between"
      >
        <div>
          <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-primary-400">
            {{ headingText || 'Corporate Workspace' }}
          </p>
          <h1 class="mt-2 text-3xl font-bold" :style="headingStyle">
            {{ employee?.fullname || 'Candidate Workspace' }}
          </h1>
          <p class="mt-1 text-sm text-slate-300" :style="subheadingStyle">
            {{ subheadingText || `${company?.name || 'Portal'} career management` }}
          </p>
        </div>
        <div class="border border-slate-700 px-4 py-2.5 text-xs">
          <span class="uppercase tracking-wider text-slate-400 block">Registered Account</span>
          <span class="font-bold text-white">{{ employee?.email }}</span>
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
          class="bg-white border border-slate-300 border-t-4 border-t-primary-700 rounded-xs p-5 space-y-4"
          :class="sidebarPosition === 'right' ? 'lg:order-2' : ''"
        >
          <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-slate-500">
            Directory Controls
          </p>
          <nav
            class="flex gap-1.5"
            :class="navStyle === 'tabs' || sidebarPosition === 'top' ? 'flex-wrap' : 'flex-col'"
          >
            <NuxtLink
              to="/employee/dashboard"
              class="px-3 py-2 border border-slate-200 rounded-xs text-xs font-bold uppercase tracking-wider text-slate-700 hover:border-primary-700 hover:text-primary-700 transition"
            >
              Overview
            </NuxtLink>
            <NuxtLink
              to="/employee/profile"
              class="px-3 py-2 border border-slate-200 rounded-xs text-xs font-bold uppercase tracking-wider text-slate-700 hover:border-primary-700 hover:text-primary-700 transition"
            >
              Candidate Profile
            </NuxtLink>
            <NuxtLink
              to="/employee/resume-builder"
              class="px-3 py-2 border border-slate-200 rounded-xs text-xs font-bold uppercase tracking-wider text-slate-700 hover:border-primary-700 hover:text-primary-700 transition"
            >
              Resume Builder
            </NuxtLink>
            <NuxtLink
              to="/jobs"
              class="px-3 py-2 border border-slate-200 rounded-xs text-xs font-bold uppercase tracking-wider text-slate-700 hover:border-primary-700 hover:text-primary-700 transition"
            >
              Open Roles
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
  navStyle,
} = useComponentSettings('employee-dashboard', {
  heading_text: 'Corporate Candidate Desk',
  subheading_text: 'Track applications, interview schedules, and offers.',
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
