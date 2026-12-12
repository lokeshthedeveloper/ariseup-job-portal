<template>
  <aside
    v-if="isVisible"
    class="bg-amber-50 border-b-4 lg:border-b-0 lg:border-r-4 border-slate-950 shrink-0 transition-all duration-200"
    :class="widthClass"
    :style="containerStyle"
  >
    <div class="p-3 lg:sticky lg:top-20 flex flex-col gap-3">
      <div class="flex items-center justify-between gap-2">
        <span
          v-show="isExpanded"
          class="inline-block bg-slate-950 text-white px-2 py-0.5 text-xs font-black uppercase tracking-widest truncate"
          :style="headingStyle"
        >
          {{ headingText || 'INDEX' }}
        </span>
        <button
          v-if="collapsible"
          type="button"
          class="p-2 border-4 border-slate-950 rounded-none bg-white text-slate-950 shadow-[3px_3px_0px_0px_rgba(15,23,42,1)] hover:bg-primary-600 hover:text-white cursor-pointer ml-auto"
          :title="isExpanded ? 'Collapse Sidebar' : 'Expand Sidebar'"
          @click="isExpanded = !isExpanded"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="3"
              d="M4 6h16M4 12h16M4 18h10"
            />
          </svg>
        </button>
      </div>

      <nav class="hidden lg:flex flex-col gap-2" :class="!isExpanded ? 'items-center' : ''">
        <NuxtLink
          v-for="item in primaryNavLinks.slice(0, 6)"
          :key="item.to"
          :to="item.to"
          :title="item.label"
          class="flex items-center gap-2.5 px-2.5 py-2 border-2 border-slate-950 bg-white hover:bg-primary-600 hover:text-white text-xs font-black uppercase tracking-wider transition"
          :style="linkStyle"
        >
          <span
            class="w-6 h-6 bg-slate-950 text-white text-xs font-black flex items-center justify-center shrink-0"
          >
            {{ item.label.slice(0, 1) }}
          </span>
          <span v-show="isExpanded" class="truncate">{{ item.label }}</span>
        </NuxtLink>
      </nav>

      <div
        v-if="showRoleLinks && isExpanded"
        class="hidden lg:block pt-2 border-t-4 border-slate-950 space-y-2"
      >
        <NuxtLink
          to="/employee/dashboard"
          class="block px-3 py-2 border-4 border-slate-950 bg-primary-600 text-white text-xs font-black uppercase text-center"
        >
          Candidate
        </NuxtLink>
        <NuxtLink
          v-if="showEmployerMenu"
          to="/employer/dashboard"
          class="block px-3 py-2 border-4 border-slate-950 bg-white text-slate-950 text-xs font-black uppercase text-center"
        >
          Employer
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
  heading_text: 'Quick Index',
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
