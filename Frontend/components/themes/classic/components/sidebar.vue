<template>
  <aside
    v-if="isVisible"
    class="bg-stone-100 border-b lg:border-b-0 lg:border-r border-stone-300 font-serif shrink-0 transition-all duration-200"
    :class="widthClass"
    :style="containerStyle"
  >
    <div class="p-3 lg:sticky lg:top-20 flex flex-col gap-3">
      <div class="flex items-center justify-between gap-2 pb-2 border-b border-stone-300">
        <span
          v-show="isExpanded"
          class="text-sm italic font-bold text-stone-800 truncate"
          :style="headingStyle"
        >
          {{ headingText || 'Contents' }}
        </span>
        <button
          v-if="collapsible"
          type="button"
          class="p-1.5 rounded-md border border-stone-400 bg-white text-stone-800 hover:border-primary-700 cursor-pointer ml-auto"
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
          class="flex items-center gap-2.5 px-2.5 py-2 rounded-md text-sm font-medium text-stone-700 hover:bg-white hover:text-primary-800 transition"
          :style="linkStyle"
        >
          <span
            class="w-6 h-6 rounded-full border border-stone-400 bg-white text-stone-800 text-xs font-bold flex items-center justify-center shrink-0"
          >
            {{ item.label.slice(0, 1) }}
          </span>
          <span v-show="isExpanded" class="truncate">{{ item.label }}</span>
        </NuxtLink>
      </nav>

      <div
        v-if="showRoleLinks && isExpanded"
        class="hidden lg:block pt-3 border-t border-stone-300 space-y-2"
      >
        <NuxtLink
          to="/employee/dashboard"
          class="block px-3 py-1.5 rounded-md border border-stone-400 bg-white text-stone-900 text-xs font-semibold text-center"
        >
          Candidate Folio
        </NuxtLink>
        <NuxtLink
          v-if="showEmployerMenu"
          to="/employer/dashboard"
          class="block px-3 py-1.5 rounded-md bg-stone-800 text-stone-50 text-xs font-semibold text-center"
        >
          Employer Folio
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
  heading_text: 'Heritage Index',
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
