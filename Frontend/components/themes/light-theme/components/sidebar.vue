<template>
  <aside
    v-if="isVisible"
    class="bg-sky-50/40 border-b lg:border-b-0 lg:border-r border-slate-100 shrink-0 transition-all duration-200"
    :class="widthClass"
    :style="containerStyle"
  >
    <div class="p-3 lg:sticky lg:top-20 flex flex-col gap-3">
      <div class="flex items-center justify-between gap-2">
        <span
          v-show="isExpanded"
          class="text-xs font-semibold text-primary-600 truncate pl-2"
          :style="headingStyle"
        >
          {{ headingText || 'Explore' }}
        </span>
        <button
          v-if="collapsible"
          type="button"
          class="p-2 rounded-full bg-white border border-slate-200 text-slate-600 hover:text-primary-600 shadow-2xs cursor-pointer ml-auto"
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
          class="flex items-center gap-2.5 px-3 py-2 rounded-full text-sm font-medium text-slate-600 hover:bg-white hover:text-primary-600 hover:shadow-2xs transition"
          :style="linkStyle"
        >
          <span
            class="w-6 h-6 rounded-full bg-primary-50 text-primary-600 text-xs font-semibold flex items-center justify-center shrink-0"
          >
            {{ item.label.slice(0, 1) }}
          </span>
          <span v-show="isExpanded" class="truncate">{{ item.label }}</span>
        </NuxtLink>
      </nav>

      <div
        v-if="showRoleLinks && isExpanded"
        class="hidden lg:block mt-2 pt-3 border-t border-slate-100 space-y-2"
      >
        <NuxtLink
          to="/employee/dashboard"
          class="block px-4 py-2 rounded-full text-xs font-medium bg-white border border-slate-200 text-primary-600 text-center"
        >
          Candidate Portal
        </NuxtLink>
        <NuxtLink
          v-if="showEmployerMenu"
          to="/employer/dashboard"
          class="block px-4 py-2 rounded-full text-xs font-medium bg-primary-50 text-primary-700 text-center"
        >
          Employer Portal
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
  heading_text: 'Explore Sidebar',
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
