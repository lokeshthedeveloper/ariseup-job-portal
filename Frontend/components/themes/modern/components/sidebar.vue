<template>
  <aside
    v-if="isVisible"
    class="bg-zinc-50/90 border-b lg:border-b-0 lg:border-r border-zinc-200/80 shrink-0 transition-all duration-200"
    :class="widthClass"
    :style="containerStyle"
  >
    <div class="p-3 lg:sticky lg:top-20 flex flex-col gap-3">
      <div class="flex items-center justify-between gap-2">
        <span
          v-show="isExpanded"
          class="text-[11px] font-bold uppercase tracking-wider text-zinc-500 truncate px-2"
          :style="headingStyle"
        >
          {{ headingText || 'Workspace' }}
        </span>
        <button
          v-if="collapsible"
          type="button"
          class="p-2 rounded-xl bg-white border border-zinc-200 text-zinc-700 hover:border-zinc-400 shadow-2xs cursor-pointer ml-auto"
          :title="isExpanded ? 'Collapse Sidebar' : 'Expand Sidebar'"
          @click="isExpanded = !isExpanded"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              d="M4 6h16M4 12h16M4 18h10"
            />
          </svg>
        </button>
      </div>

      <nav class="hidden lg:flex flex-col gap-1" :class="!isExpanded ? 'items-center' : ''">
        <NuxtLink
          v-for="item in primaryNavLinks.slice(0, 6)"
          :key="item.to"
          :to="item.to"
          :title="item.label"
          class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-sm font-medium text-zinc-600 hover:bg-white hover:text-zinc-950 hover:shadow-2xs transition"
          :style="linkStyle"
        >
          <span
            class="w-6 h-6 rounded-lg bg-zinc-200/70 text-zinc-800 text-xs font-bold flex items-center justify-center shrink-0"
          >
            {{ item.label.slice(0, 1) }}
          </span>
          <span v-show="isExpanded" class="truncate">{{ item.label }}</span>
        </NuxtLink>
      </nav>

      <div
        v-if="showRoleLinks && isExpanded"
        class="hidden lg:block pt-2 border-t border-zinc-200 space-y-1.5"
      >
        <NuxtLink
          to="/employee/dashboard"
          class="block px-3 py-2 rounded-xl text-xs font-semibold bg-zinc-900 text-white text-center"
        >
          Candidate App
        </NuxtLink>
        <NuxtLink
          v-if="showEmployerMenu"
          to="/employer/dashboard"
          class="block px-3 py-2 rounded-xl text-xs font-semibold bg-white border border-zinc-200 text-zinc-800 text-center"
        >
          Employer App
        </NuxtLink>
      </div>
    </div>
  </aside>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { getSidebarWidthClass } from '~/utils/themeTokens';

const {
  isVisible,
  headingText,
  containerStyle,
  headingStyle,
  linkStyle,
  sidebarWidth,
  showRoleLinks,
  collapsible,
} = useComponentSettings('sidebar', {
  heading_text: 'Workspace Dock',
});

const { primaryNavLinks, showEmployerMenu } = usePortalNavigation();
const isExpanded = ref(!collapsible.value);

watch(collapsible, (val) => {
  if (!val) isExpanded.value = true;
});

const widthClass = computed(() =>
  getSidebarWidthClass(sidebarWidth.value, collapsible.value && !isExpanded.value),
);
</script>
