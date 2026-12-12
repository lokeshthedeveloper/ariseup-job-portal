<template>
  <aside
    v-if="isVisible"
    class="bg-slate-100 border-b lg:border-b-0 lg:border-r-2 border-slate-300 shrink-0 transition-all duration-200"
    :class="widthClass"
    :style="containerStyle"
  >
    <div class="p-3 lg:sticky lg:top-24 flex flex-col gap-3">
      <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-300">
        <span
          v-show="isExpanded"
          class="text-[11px] font-bold uppercase tracking-[0.2em] text-slate-800 truncate"
          :style="headingStyle"
        >
          {{ headingText || 'Directory' }}
        </span>
        <button
          v-if="collapsible"
          type="button"
          class="p-1.5 border border-slate-400 rounded-xs bg-white text-slate-800 hover:border-primary-700 cursor-pointer ml-auto"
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

      <nav
        class="hidden lg:flex flex-col divide-y divide-slate-200"
        :class="!isExpanded ? 'items-center' : ''"
      >
        <NuxtLink
          v-for="item in primaryNavLinks.slice(0, 6)"
          :key="item.to"
          :to="item.to"
          :title="item.label"
          class="flex items-center gap-2.5 px-2 py-2.5 text-xs font-bold uppercase tracking-wider text-slate-700 hover:bg-white hover:text-primary-700 transition"
          :style="linkStyle"
        >
          <span
            class="w-6 h-6 bg-slate-800 text-white rounded-xs text-[11px] font-bold flex items-center justify-center shrink-0"
          >
            {{ item.label.slice(0, 1) }}
          </span>
          <span v-show="isExpanded" class="truncate">{{ item.label }}</span>
        </NuxtLink>
      </nav>

      <div
        v-if="showRoleLinks && isExpanded"
        class="hidden lg:block pt-2 border-t border-slate-300 space-y-1.5"
      >
        <NuxtLink
          to="/employee/dashboard"
          class="block px-3 py-2 rounded-xs text-xs font-bold uppercase tracking-wider bg-primary-700 text-white text-center"
        >
          Candidate Access
        </NuxtLink>
        <NuxtLink
          v-if="showEmployerMenu"
          to="/employer/dashboard"
          class="block px-3 py-2 rounded-xs text-xs font-bold uppercase tracking-wider bg-white border border-slate-400 text-slate-800 text-center"
        >
          Employer Access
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
  heading_text: 'Corporate Directory',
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
