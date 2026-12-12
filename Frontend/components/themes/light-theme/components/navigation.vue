<template>
  <nav
    v-if="isVisible"
    class="bg-sky-50/40 border-b border-slate-100 py-3 text-slate-600"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div
        class="flex items-center justify-center flex-wrap gap-2"
        :class="orientation === 'vertical' ? 'flex-col items-start' : ''"
      >
        <NuxtLink
          v-for="item in categoryNavLinks"
          :key="item.to"
          :to="item.to"
          class="transition font-medium rounded-full px-4 py-1.5 bg-white border border-slate-100 hover:border-primary-300 hover:text-primary-600 shadow-2xs"
          :class="[
            getNavSizeClass(fontSize),
            hoverStyle === 'lift' ? 'hover:-translate-y-0.5' : '',
          ]"
          :style="linkStyle"
        >
          {{ item.label }}
        </NuxtLink>
      </div>
    </div>
  </nav>
</template>

<script setup lang="ts">
import { getNavSizeClass } from '~/utils/themeTokens';

const { isVisible, containerStyle, containerClass, linkStyle, orientation, hoverStyle, fontSize } =
  useComponentSettings('navigation', {
    heading_text: 'Navigation',
  });

const { categoryNavLinks } = usePortalNavigation();
</script>
