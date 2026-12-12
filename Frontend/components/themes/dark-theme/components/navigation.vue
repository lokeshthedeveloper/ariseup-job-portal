<template>
  <nav
    v-if="isVisible"
    class="bg-slate-900 border-b border-slate-800 py-3 text-slate-300"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div
        class="flex items-center justify-between flex-wrap gap-3"
        :class="orientation === 'vertical' ? 'flex-col items-start' : ''"
      >
        <div
          class="flex items-center flex-wrap"
          :class="[
            orientation === 'vertical' ? 'flex-col items-start' : '',
            getNavGapClass(itemSpacing),
          ]"
        >
          <NuxtLink
            v-for="item in categoryNavLinks"
            :key="item.to"
            :to="item.to"
            class="transition font-medium text-slate-300 hover:text-primary-400"
            :class="[getNavSizeClass(fontSize), itemClass]"
            :style="linkStyle"
          >
            {{ item.label }}
          </NuxtLink>
        </div>

        <NuxtLink
          to="/employer/jobs/create"
          class="hidden md:inline-flex items-center gap-2 text-xs font-semibold px-3 py-1 rounded-full bg-primary-500/15 text-primary-300 border border-primary-500/30 hover:bg-primary-500/25 transition"
        >
          <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
          <span>Hiring Now &middot; Post a Role</span>
        </NuxtLink>
      </div>
    </div>
  </nav>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { getNavGapClass, getNavSizeClass } from '~/utils/themeTokens';

const {
  isVisible,
  containerStyle,
  containerClass,
  linkStyle,
  orientation,
  activeLinkStyle,
  hoverStyle,
  fontSize,
  itemSpacing,
} = useComponentSettings('navigation', {
  heading_text: 'Navigation',
});

const { categoryNavLinks } = usePortalNavigation();

const itemClass = computed(() => {
  const base =
    activeLinkStyle.value === 'pill'
      ? 'px-3 py-1 rounded-full bg-slate-800/70 hover:bg-primary-600 hover:text-white'
      : activeLinkStyle.value === 'bar'
        ? 'border-l-2 border-primary-500/40 pl-2.5 hover:border-primary-400'
        : 'border-b-2 border-transparent hover:border-primary-400 pb-0.5';
  const hover = hoverStyle.value === 'lift' ? 'hover:-translate-y-0.5' : '';
  return `${base} ${hover}`;
});
</script>
