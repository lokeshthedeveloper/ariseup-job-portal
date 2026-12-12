<template>
  <div
    class="min-h-screen flex flex-col overflow-x-clip"
    :class="[`theme-${themeSlug}`, profile.pageBgClass, profile.fontClass]"
  >
    <div class="flex flex-col min-h-screen">
      <component :is="headerComponent" v-if="headerComponent" />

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
