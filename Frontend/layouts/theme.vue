<template>
  <div
    class="min-h-screen flex flex-col overflow-x-clip"
    :class="[`theme-${themeSlug}`, profile.pageBgClass, profile.fontClass]"
  >
    <div class="flex flex-col min-h-screen">
      <div
        v-if="$slots.hero && isHeroMergedHeader"
        class="relative overflow-x-clip transition-all"
        :class="heroSectionFrameClass"
        :style="heroBannerAppearance.style"
      >
        <component :is="headerComponent" v-if="headerComponent" />
        <slot name="hero" />
      </div>
      <template v-else>
        <component :is="headerComponent" v-if="headerComponent" />
        <slot v-if="$slots.hero" name="hero" />
      </template>

      <component :is="navComponent" v-if="navComponent" />

      <div
        class="flex-grow flex flex-col lg:flex-row"
        :class="sidebarPosition === 'right' ? 'lg:flex-row-reverse' : ''"
      >
        <component :is="sidebarComponent" v-if="sidebarComponent" />

        <main class="flex-1 min-w-0">
          <slot />
        </main>
      </div>

      <component :is="footerComponent" v-if="footerComponent" />
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { getThemeProfile } from '~/utils/themeTokens';

const { themeSlug, resolveThemeComponent, isComponentVisible } = useThemeConfig();

const profile = computed(() => getThemeProfile(themeSlug.value));

const { sidebarPosition: sidebarPosSetting } = useComponentSettings('sidebar');
const sidebarPosition = computed(() => (sidebarPosSetting.value === 'right' ? 'right' : 'left'));

const {
  bannerAppearance: heroBannerAppearance,
  sectionFrameClass: heroSectionFrameClass,
  isHeroMergedHeader,
} = useComponentSettings('hero-section');

const headerComponent = computed(() => {
  if (!isComponentVisible('header', true)) return null;
  return resolveThemeComponent('header');
});

const navComponent = computed(() => {
  if (!isComponentVisible('navigation', true)) return null;
  return resolveThemeComponent('navigation');
});

const sidebarComponent = computed(() => {
  if (!isComponentVisible('sidebar', true)) return null;
  return resolveThemeComponent('sidebar');
});

const footerComponent = computed(() => {
  if (!isComponentVisible('footer', true)) return null;
  return resolveThemeComponent('footer');
});
</script>
