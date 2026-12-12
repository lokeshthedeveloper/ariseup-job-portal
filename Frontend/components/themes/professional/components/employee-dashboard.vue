<template>
  <section
    v-if="isVisible"
    class="bg-slate-50 text-slate-900 py-10"
    :class="sectionFrameClass"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-6']">
      <div
        class="rounded-lg bg-slate-900 text-white border-l-4 border-l-primary-500 p-7 shadow-lg flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between"
      >
        <div>
          <p class="text-xs font-bold uppercase tracking-[0.2em] text-primary-300">
            {{ headingText || 'Executive Portal' }}
          </p>
          <h1 class="mt-2 text-3xl font-bold text-white" :style="headingStyle">
            {{ employee?.fullname || 'Candidate Workspace' }}
          </h1>
          <p class="mt-1 text-sm text-slate-300" :style="subheadingStyle">
            {{ subheadingText || `${company?.name || 'Portal'} member dashboard` }}
          </p>
        </div>
        <div class="rounded bg-slate-800 border border-slate-700 px-4 py-2.5 text-xs">
          <span class="text-slate-400 block">Registered Email</span>
          <span class="font-semibold">{{ employee?.email }}</span>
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
          class="bg-white border border-slate-200 border-l-4 border-l-primary-600 rounded-lg p-5 shadow-xs space-y-4"
          :class="sidebarPosition === 'right' ? 'lg:order-2' : ''"
        >
          <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Workspace Links</p>
          <nav
            class="flex gap-1.5"
            :class="navStyle === 'tabs' || sidebarPosition === 'top' ? 'flex-wrap' : 'flex-col'"
          >
            <NuxtLink
              to="/employee/dashboard"
              class="px-3 py-2 rounded-lg text-xs font-semibold text-slate-700 hover:bg-slate-100 hover:text-primary-700 transition"
            >
              Dashboard Overview
            </NuxtLink>
            <NuxtLink
              to="/employee/profile"
              class="px-3 py-2 rounded-lg text-xs font-semibold text-slate-700 hover:bg-slate-100 hover:text-primary-700 transition"
            >
              Candidate Profile
            </NuxtLink>
            <NuxtLink
              to="/employee/resume-builder"
              class="px-3 py-2 rounded-lg text-xs font-semibold text-slate-700 hover:bg-slate-100 hover:text-primary-700 transition"
            >
              Resume Builder
            </NuxtLink>
            <NuxtLink
              to="/jobs"
              class="px-3 py-2 rounded-lg text-xs font-semibold text-slate-700 hover:bg-slate-100 hover:text-primary-700 transition"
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
  heading_text: 'Executive Candidate Workspace',
  subheading_text: 'Track applications, interview stages, and career profile settings.',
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
