<template>
  <nav
    v-if="isVisible"
    class="bg-slate-950 text-white border-b-4 border-primary-600 py-2.5"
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
            class="px-3 py-1 border-2 border-slate-700 hover:border-primary-400 hover:bg-primary-600 hover:text-white font-black uppercase tracking-wider transition"
            :class="getNavSizeClass(fontSize)"
            :style="linkStyle"
          >
            {{ item.label }}
          </NuxtLink>
        </div>

        <NuxtLink
          to="/contact"
          class="hidden md:inline-block px-3 py-1 bg-amber-300 text-slate-950 font-black uppercase text-xs tracking-wider"
        >
          Support Desk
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
