<template>
  <nav
    v-if="isVisible"
    class="bg-gradient-to-r from-primary-50/80 via-white to-secondary-50/80 border-b border-primary-100 py-3"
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
            class="px-3.5 py-1.5 rounded-2xl font-semibold text-slate-700 hover:bg-gradient-to-r hover:from-primary-600 hover:to-secondary-600 hover:text-white transition"
            :class="[
              getNavSizeClass(fontSize),
              hoverStyle === 'lift' ? 'hover:-translate-y-0.5' : '',
            ]"
            :style="linkStyle"
          >
            {{ item.label }}
          </NuxtLink>
        </div>

        <NuxtLink
          to="/jobs?sort=featured"
          class="hidden md:inline-flex text-xs font-extrabold uppercase tracking-wider text-secondary-600 hover:underline"
        >
          Trending Openings &rarr;
        </NuxtLink>
      </div>
    </div>
  </nav>
</template>

<script setup lang="ts">
import { getNavGapClass, getNavSizeClass } from '~/utils/themeTokens';

const {
  isVisible,
  containerStyle,
  containerClass,
  linkStyle,
  orientation,
  hoverStyle,
  fontSize,
  itemSpacing,
} = useComponentSettings('navigation', {
  heading_text: 'Navigation',
});

const { categoryNavLinks } = usePortalNavigation();
</script>
