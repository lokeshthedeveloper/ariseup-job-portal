<template>
  <div class="theme-wrapper" :class="`theme-${themeSlug}`">
    <!-- Theme Layout -->
    <div class="theme-layout">
      <!-- Dynamic Header -->

      <component :is="headerComponent" v-if="headerComponent" />

      <!-- Dynamic Navigation (if separate from header) -->
      <component :is="navComponent" v-if="navComponent" />

      <!-- Main Content -->
      <main class="main-content">
        <slot />
      </main>

      <!-- Dynamic Footer -->
      <component :is="footerComponent" v-if="footerComponent" />
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from "vue";
import { useThemeStore } from "~/stores/theme";

const themeStore = useThemeStore();
const { themeSlug, hasComponent, getComponentPath, getThemeComponent } = useThemeConfig();



// Dynamic component loading based on component-specific theme
const headerComponent = computed(() => {
  const path = getComponentPath("header") || "default-theme.components.header";
  return getThemeComponent(path) || getThemeComponent("default-theme.components.header");
});

const navComponent = computed(() => {
  const path = getComponentPath("navigation");
  return path ? getThemeComponent(path) : null;
});

const footerComponent = computed(() => {
  const path = getComponentPath("footer") || "default-theme.components.footer";
  return getThemeComponent(path) || getThemeComponent("default-theme.components.footer");
});
</script>

<style scoped>
.theme-wrapper {
  @apply min-h-screen flex flex-col;
}

.theme-layout {
  @apply flex flex-col min-h-screen;
}

.main-content {
  @apply flex-grow;
}
</style>
