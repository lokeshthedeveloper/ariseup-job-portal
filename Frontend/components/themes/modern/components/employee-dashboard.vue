<template>
  <section
    v-if="isVisible"
    class="bg-zinc-50 text-zinc-900 py-10"
    :class="sectionFrameClass"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-6']">
      <div
        class="rounded-2xl bg-zinc-950 text-white p-7 shadow-xl flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between"
      >
        <div>
          <span
            class="inline-flex px-2.5 py-0.5 rounded-full bg-white/10 text-xs font-semibold text-zinc-200"
          >
            {{ headingText || 'Workspace' }}
          </span>
          <h1 class="mt-2 text-3xl font-extrabold tracking-tight" :style="headingStyle">
            {{ employee?.fullname || 'Candidate Workspace' }}
          </h1>
          <p class="mt-1 text-sm text-zinc-400" :style="subheadingStyle">
            {{ subheadingText || `${company?.name || 'Portal'} dashboard` }}
          </p>
        </div>
        <div class="rounded-xl bg-zinc-900 border border-zinc-800 px-4 py-2.5 text-xs">
          <span class="text-zinc-400 block">Signed in</span>
          <span class="font-semibold text-white">{{ employee?.email }}</span>
        </div>
      </div>

      <div
        class="grid gap-6"
        :class="
          sidebarPosition === 'top'
            ? 'grid-cols-1'
            : sidebarPosition === 'right'
              ? 'lg:grid-cols-[1fr_260px]'
              : 'lg:grid-cols-[260px_1fr]'
        "
      >
        <aside
          class="p-4 space-y-3"
          :class="[
            getCardVariantClass(cardStyle, 'modern'),
            sidebarPosition === 'right' ? 'lg:order-2' : '',
          ]"
        >
          <p class="text-[11px] font-bold uppercase tracking-wider text-zinc-400 px-2">Menu</p>
          <nav
            class="flex gap-1"
            :class="navStyle === 'tabs' || sidebarPosition === 'top' ? 'flex-wrap' : 'flex-col'"
          >
            <NuxtLink
              to="/employee/dashboard"
              class="px-3 py-2 rounded-xl text-xs font-semibold text-zinc-700 hover:bg-zinc-100 hover:text-zinc-950 transition"
            >
              Overview
            </NuxtLink>
            <NuxtLink
              to="/employee/profile"
              class="px-3 py-2 rounded-xl text-xs font-semibold text-zinc-700 hover:bg-zinc-100 hover:text-zinc-950 transition"
            >
              Profile
            </NuxtLink>
            <NuxtLink
              to="/employee/resume-builder"
              class="px-3 py-2 rounded-xl text-xs font-semibold text-zinc-700 hover:bg-zinc-100 hover:text-zinc-950 transition"
            >
              Resume Builder
            </NuxtLink>
            <NuxtLink
              to="/jobs"
              class="px-3 py-2 rounded-xl text-xs font-semibold text-zinc-700 hover:bg-zinc-100 hover:text-zinc-950 transition"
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
  heading_text: 'Candidate App',
  subheading_text: 'Applications, interviews, and saved roles in one clean view.',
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
