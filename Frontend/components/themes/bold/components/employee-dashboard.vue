<template>
  <section
    v-if="isVisible"
    class="bg-amber-50/30 text-slate-950 py-10"
    :class="sectionFrameClass"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-6']">
      <div
        class="bg-slate-950 text-white border-4 border-slate-950 p-7 shadow-[8px_8px_0px_0px_rgb(var(--color-primary-600))] flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between"
      >
        <div>
          <span
            class="inline-block bg-primary-600 text-white px-2.5 py-0.5 text-xs font-black uppercase tracking-widest"
          >
            {{ headingText || 'DASHBOARD' }}
          </span>
          <h1
            class="mt-2 text-3xl md:text-4xl font-black uppercase text-white"
            :style="headingStyle"
          >
            {{ employee?.fullname || 'Candidate Workspace' }}
          </h1>
          <p class="mt-1 text-sm font-medium text-slate-300" :style="subheadingStyle">
            {{ subheadingText || `${company?.name || 'Portal'} member dashboard` }}
          </p>
        </div>
        <div class="border-4 border-white px-4 py-2 text-xs font-black uppercase">
          {{ employee?.email }}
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
          class="bg-white border-4 border-slate-950 p-5 shadow-[6px_6px_0px_0px_rgba(15,23,42,1)] space-y-4"
          :class="sidebarPosition === 'right' ? 'lg:order-2' : ''"
        >
          <p class="text-xs font-black uppercase tracking-widest text-slate-950">ACTIONS</p>
          <nav
            class="flex gap-2"
            :class="navStyle === 'tabs' || sidebarPosition === 'top' ? 'flex-wrap' : 'flex-col'"
          >
            <NuxtLink
              to="/employee/dashboard"
              class="px-3 py-2 border-2 border-slate-950 font-black uppercase text-xs hover:bg-slate-950 hover:text-white transition"
            >
              Overview
            </NuxtLink>
            <NuxtLink
              to="/employee/profile"
              class="px-3 py-2 border-2 border-slate-950 font-black uppercase text-xs hover:bg-slate-950 hover:text-white transition"
            >
              Profile
            </NuxtLink>
            <NuxtLink
              to="/employee/resume-builder"
              class="px-3 py-2 border-2 border-slate-950 font-black uppercase text-xs hover:bg-slate-950 hover:text-white transition"
            >
              Resume
            </NuxtLink>
            <NuxtLink
              to="/jobs"
              class="px-3 py-2 border-2 border-slate-950 bg-primary-600 text-white font-black uppercase text-xs hover:bg-slate-950 transition"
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
  heading_text: 'Candidate Hub',
  subheading_text: 'Direct access to applications and active job listings.',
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
