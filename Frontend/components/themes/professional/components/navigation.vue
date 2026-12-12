<template>
  <nav
    v-if="isVisible"
    class="bg-slate-800 text-slate-200 border-b border-slate-700 py-2.5"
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
            class="font-medium text-slate-200 hover:text-primary-400 transition"
            :class="[
              getNavSizeClass(fontSize),
              activeLinkStyle === 'pill' ? 'px-3 py-1 rounded-md bg-slate-700/70' : '',
            ]"
            :style="linkStyle"
          >
            {{ item.label }}
          </NuxtLink>
        </div>

        <NuxtLink
          to="/employer/login"
          class="hidden md:inline-block text-xs font-semibold text-primary-300 hover:text-white transition"
        >
          Recruiter Access &rarr;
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
  activeLinkStyle,
  fontSize,
  itemSpacing,
} = useComponentSettings('navigation', {
  heading_text: 'Navigation',
});

const { categoryNavLinks } = usePortalNavigation();
</script>
