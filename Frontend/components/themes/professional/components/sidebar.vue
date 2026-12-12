<template>
  <aside
    v-if="isVisible"
    class="bg-slate-900 text-slate-200 border-b lg:border-b-0 lg:border-r border-slate-800 shrink-0 transition-all duration-200"
    :class="widthClass"
    :style="containerStyle"
  >
    <div class="p-3 lg:sticky lg:top-20 flex flex-col gap-3">
      <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-800">
        <span
          v-show="isExpanded"
          class="text-[11px] font-bold uppercase tracking-[0.16em] text-primary-400 truncate"
          :style="headingStyle"
        >
          {{ headingText || 'Executive Nav' }}
        </span>
        <button
          v-if="collapsible"
          type="button"
          class="p-2 rounded-lg bg-slate-800 text-slate-300 hover:bg-primary-600 hover:text-white cursor-pointer ml-auto"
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
          class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-sm font-medium text-slate-300 border-l-2 border-transparent hover:border-primary-500 hover:bg-slate-800 hover:text-white transition"
          :style="linkStyle"
        >
          <span
            class="w-6 h-6 rounded-md bg-slate-800 text-primary-400 text-xs font-bold flex items-center justify-center shrink-0"
          >
            {{ item.label.slice(0, 1) }}
          </span>
          <span v-show="isExpanded" class="truncate">{{ item.label }}</span>
        </NuxtLink>
      </nav>

      <div
        v-if="showRoleLinks && isExpanded"
        class="hidden lg:block pt-3 border-t border-slate-800 space-y-2"
      >
        <NuxtLink
          to="/employee/dashboard"
          class="block px-3 py-2 rounded-lg text-xs font-semibold bg-primary-600 text-white text-center hover:bg-primary-500"
        >
          Candidate Workspace
        </NuxtLink>
        <NuxtLink
          v-if="showEmployerMenu"
          to="/employer/dashboard"
          class="block px-3 py-2 rounded-lg text-xs font-semibold bg-slate-800 text-slate-200 text-center hover:bg-slate-700"
        >
          Employer Workspace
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
  heading_text: 'Executive Rail',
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
