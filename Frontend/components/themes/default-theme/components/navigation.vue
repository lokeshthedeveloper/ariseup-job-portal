<template>
  <nav
    v-if="isVisible"
    class="bg-primary-50/70 border-b border-primary-100 py-2.5 text-slate-700"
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
            class="transition font-medium"
            :class="[getNavSizeClass(fontSize), itemClass]"
            :style="linkStyle"
          >
            {{ item.label }}
          </NuxtLink>
        </div>
        <div class="hidden md:flex items-center gap-3 text-xs">
          <span class="text-slate-500">Need guidance?</span>
          <NuxtLink
            to="/contact"
            class="font-semibold text-primary-600 hover:text-primary-700 transition"
            :style="linkStyle"
          >
            Contact Support
          </NuxtLink>
        </div>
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
  const active =
    activeLinkStyle.value === 'pill'
      ? 'px-3 py-1 rounded-full hover:bg-primary-100'
      : activeLinkStyle.value === 'bar'
        ? 'border-l-2 border-transparent hover:border-primary-600 pl-2'
        : 'border-b-2 border-transparent hover:border-primary-600 pb-0.5';
  const hover =
    hoverStyle.value === 'lift'
      ? 'hover:-translate-y-0.5'
      : hoverStyle.value === 'bg'
        ? 'px-2.5 py-1 rounded-lg hover:bg-white'
        : 'hover:text-primary-600';
  return `${active} ${hover}`;
});
</script>
