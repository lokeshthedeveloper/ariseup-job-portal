<template>
  <section
    v-if="isVisible"
    class="bg-stone-100 text-stone-900 font-serif py-10"
    :class="sectionFrameClass"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-6']">
      <div
        class="bg-stone-900 text-stone-50 border-b-4 border-primary-700 rounded-md p-7 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between"
      >
        <div>
          <p class="text-xs italic text-primary-300">{{ headingText || 'Member Folio' }}</p>
          <h1 class="mt-2 text-3xl font-bold" :style="headingStyle">
            {{ employee?.fullname || 'Candidate Folio' }}
          </h1>
          <p class="mt-1 text-sm text-stone-300" :style="subheadingStyle">
            {{ subheadingText || `${company?.name || 'Portal'} member dashboard` }}
          </p>
        </div>
        <div class="font-sans border border-stone-700 rounded px-4 py-2 text-xs">
          <span class="text-stone-400 block">Registered Email</span>
          <span class="font-semibold">{{ employee?.email }}</span>
        </div>
      </div>

      <div
        class="grid gap-6 font-sans"
        :class="
          sidebarPosition === 'top'
            ? 'grid-cols-1'
            : sidebarPosition === 'right'
              ? 'lg:grid-cols-[1fr_270px]'
              : 'lg:grid-cols-[270px_1fr]'
        "
      >
        <aside
          class="bg-white border border-stone-300 rounded-md p-5 space-y-4"
          :class="sidebarPosition === 'right' ? 'lg:order-2' : ''"
        >
          <p
            class="font-serif italic text-sm font-bold text-stone-800 border-b border-stone-200 pb-2"
          >
            Contents
          </p>
          <nav
            class="flex gap-1.5"
            :class="navStyle === 'tabs' || sidebarPosition === 'top' ? 'flex-wrap' : 'flex-col'"
          >
            <NuxtLink
              to="/employee/dashboard"
              class="px-3 py-2 rounded text-xs font-semibold text-stone-700 hover:bg-stone-100 hover:text-primary-800 transition"
            >
              Overview
            </NuxtLink>
            <NuxtLink
              to="/employee/profile"
              class="px-3 py-2 rounded text-xs font-semibold text-stone-700 hover:bg-stone-100 hover:text-primary-800 transition"
            >
              Edit Profile
            </NuxtLink>
            <NuxtLink
              to="/employee/resume-builder"
              class="px-3 py-2 rounded text-xs font-semibold text-stone-700 hover:bg-stone-100 hover:text-primary-800 transition"
            >
              Resume Builder
            </NuxtLink>
            <NuxtLink
              to="/jobs"
              class="px-3 py-2 rounded text-xs font-semibold text-stone-700 hover:bg-stone-100 hover:text-primary-800 transition"
            >
              Job Registry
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
  heading_text: 'Candidate Folio',
  subheading_text: 'Inspect applications, interviews, and curated opportunities.',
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
