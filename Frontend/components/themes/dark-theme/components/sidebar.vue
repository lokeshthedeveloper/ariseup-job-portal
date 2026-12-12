<template>
  <aside
    v-if="isVisible"
    class="bg-slate-950 text-slate-200 border-b lg:border-b-0 lg:border-r border-slate-800 shrink-0 transition-all duration-200"
    :class="widthClass"
    :style="containerStyle"
  >
    <div class="p-3 lg:sticky lg:top-20 flex flex-col gap-3">
      <div class="flex items-center justify-between gap-2">
        <span
          v-show="isExpanded"
          class="text-[11px] font-bold uppercase tracking-widest text-primary-400 truncate"
          :style="headingStyle"
        >
          {{ headingText || 'Command Dock' }}
        </span>
        <button
          v-if="collapsible"
          type="button"
          class="p-2 rounded-xl bg-slate-900 border border-slate-800 text-slate-300 hover:border-primary-500 hover:text-white cursor-pointer ml-auto"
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

      <nav class="hidden lg:flex flex-col gap-1.5" :class="!isExpanded ? 'items-center' : ''">
        <NuxtLink
          v-for="item in primaryNavLinks.slice(0, 6)"
          :key="item.to"
          :to="item.to"
          :title="item.label"
          class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-sm font-medium text-slate-300 border-l-2 border-transparent hover:border-primary-500 hover:bg-slate-900 hover:text-white transition"
          :style="linkStyle"
        >
          <span
            class="w-6 h-6 rounded-lg bg-slate-900 border border-slate-700 text-primary-400 text-xs font-bold flex items-center justify-center shrink-0"
          >
            {{ item.label.slice(0, 1) }}
          </span>
          <span v-show="isExpanded" class="truncate">{{ item.label }}</span>
        </NuxtLink>
      </nav>

      <div
        v-if="showRoleLinks && isExpanded"
        class="hidden lg:block mt-2 pt-3 border-t border-slate-800 space-y-2"
      >
        <p class="text-[10px] font-bold uppercase tracking-widest text-slate-500">Workspaces</p>
        <NuxtLink
          to="/employee/dashboard"
          class="block px-3 py-2 rounded-xl text-xs font-semibold bg-primary-500/15 text-primary-300 border border-primary-500/30 hover:bg-primary-500/25"
        >
          Candidate Dashboard
        </NuxtLink>
        <NuxtLink
          v-if="showEmployerMenu"
          to="/employer/dashboard"
          class="block px-3 py-2 rounded-xl text-xs font-semibold bg-slate-900 text-slate-300 border border-slate-800 hover:border-slate-700"
        >
          Employer Desk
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
  heading_text: 'Command Dock',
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
