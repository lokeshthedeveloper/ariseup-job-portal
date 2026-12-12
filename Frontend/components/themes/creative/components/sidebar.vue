<template>
  <aside
    v-if="isVisible"
    class="bg-gradient-to-b from-primary-50/70 via-white to-secondary-50/70 border-b lg:border-b-0 lg:border-r border-primary-100 shrink-0 transition-all duration-200"
    :class="widthClass"
    :style="containerStyle"
  >
    <div class="p-3 lg:sticky lg:top-20 flex flex-col gap-3">
      <div class="flex items-center justify-between gap-2">
        <span
          v-show="isExpanded"
          class="text-xs font-extrabold uppercase tracking-widest text-secondary-600 truncate"
          :style="headingStyle"
        >
          {{ headingText || 'Studio Nav' }}
        </span>
        <button
          v-if="collapsible"
          type="button"
          class="p-2 rounded-2xl bg-gradient-to-r from-primary-600 to-secondary-600 text-white shadow-sm cursor-pointer ml-auto"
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
          class="flex items-center gap-2.5 px-2.5 py-2 rounded-2xl text-sm font-semibold text-slate-700 hover:bg-gradient-to-r hover:from-primary-600 hover:to-secondary-600 hover:text-white transition"
          :style="linkStyle"
        >
          <span
            class="w-7 h-7 rounded-xl bg-primary-100 text-primary-700 text-xs font-extrabold flex items-center justify-center shrink-0"
          >
            {{ item.label.slice(0, 1) }}
          </span>
          <span v-show="isExpanded" class="truncate">{{ item.label }}</span>
        </NuxtLink>
      </nav>

      <div v-if="showRoleLinks && isExpanded" class="hidden lg:block pt-2 space-y-2">
        <NuxtLink
          to="/employee/dashboard"
          class="block px-3.5 py-2 rounded-2xl text-xs font-bold bg-white border-2 border-primary-200 text-primary-700 text-center"
        >
          Candidate Studio
        </NuxtLink>
        <NuxtLink
          v-if="showEmployerMenu"
          to="/employer/dashboard"
          class="block px-3.5 py-2 rounded-2xl text-xs font-bold bg-white border-2 border-secondary-200 text-secondary-700 text-center"
        >
          Employer Studio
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
  heading_text: 'Studio Sidebar',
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
