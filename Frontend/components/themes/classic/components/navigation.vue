<template>
  <nav
    v-if="isVisible"
    class="bg-stone-100 border-b border-stone-300 py-2.5 text-stone-700 font-serif"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div
        class="flex items-center justify-between flex-wrap gap-4"
        :class="orientation === 'vertical' ? 'flex-col items-start' : ''"
      >
        <div
          class="flex items-center flex-wrap"
          :class="[
            orientation === 'vertical' ? 'flex-col items-start' : '',
            getNavGapClass(itemSpacing),
          ]"
        >
          <span class="italic text-xs text-stone-500">Index:</span>
          <NuxtLink
            v-for="item in categoryNavLinks"
            :key="item.to"
            :to="item.to"
            class="font-medium hover:text-primary-700 underline-offset-4 hover:underline transition"
            :class="getNavSizeClass(fontSize)"
            :style="linkStyle"
          >
            {{ item.label }}
          </NuxtLink>
        </div>

        <NuxtLink
          to="/about"
          class="hidden md:inline-block text-xs italic text-stone-600 hover:text-primary-700 transition"
          :style="linkStyle"
        >
          About Our Heritage &rarr;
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
