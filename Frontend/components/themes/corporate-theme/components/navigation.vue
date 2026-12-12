<template>
  <nav
    v-if="isVisible"
    class="bg-slate-100 border-b border-slate-300 py-2.5 text-slate-700"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div class="flex items-center justify-between flex-wrap gap-3">
        <div
          class="flex items-center flex-wrap"
          :class="[
            orientation === 'vertical' ? 'flex-col items-start' : '',
            getNavGapClass(itemSpacing),
          ]"
        >
          <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-slate-400">
            Channels:
          </span>
          <NuxtLink
            v-for="item in categoryNavLinks"
            :key="item.to"
            :to="item.to"
            class="uppercase tracking-wider font-bold text-slate-700 hover:text-primary-700 transition"
            :class="[getNavSizeClass(fontSize), itemClass]"
            :style="linkStyle"
          >
            {{ item.label }}
          </NuxtLink>
        </div>

        <NuxtLink
          to="/companies"
          class="text-xs font-bold uppercase tracking-wider text-primary-700 hover:underline"
          :style="linkStyle"
        >
          Employer Directory &rarr;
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
  fontSize,
  itemSpacing,
} = useComponentSettings('navigation', {
  heading_text: 'Navigation',
});

const { categoryNavLinks } = usePortalNavigation();

const itemClass = computed(() =>
  activeLinkStyle.value === 'pill'
    ? 'px-2.5 py-1 bg-white border border-slate-300 rounded-xs'
    : 'border-b-2 border-transparent hover:border-primary-700 pb-0.5',
);
</script>
