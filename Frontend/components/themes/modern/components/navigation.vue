<template>
  <nav
    v-if="isVisible"
    class="bg-zinc-50 border-b border-zinc-200/80 py-2.5 text-zinc-600"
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
            class="px-3 py-1 rounded-lg font-medium hover:bg-white hover:text-zinc-950 hover:shadow-2xs transition"
            :class="getNavSizeClass(fontSize)"
            :style="linkStyle"
          >
            {{ item.label }}
          </NuxtLink>
        </div>

        <NuxtLink
          to="/jobs"
          class="hidden md:inline-flex items-center gap-1.5 text-xs font-semibold text-primary-600 hover:text-primary-700 transition"
        >
          <span>View All Roles</span>
          <span>&rarr;</span>
        </NuxtLink>
      </div>
    </div>
  </nav>
</template>

<script setup lang="ts">
import { getNavGapClass, getNavSizeClass } from '~/utils/themeTokens';

const { isVisible, containerStyle, containerClass, linkStyle, orientation, fontSize, itemSpacing } =
  useComponentSettings('navigation', {
    heading_text: 'Navigation',
  });

const { categoryNavLinks } = usePortalNavigation();
</script>
