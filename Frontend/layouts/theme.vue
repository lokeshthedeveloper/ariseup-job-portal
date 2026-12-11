<template>
  <div class="min-h-screen flex flex-col" :class="`theme-${themeSlug}`">
    <div class="flex flex-col min-h-screen">
      <!-- Dynamic Header -->
      <component :is="headerComponent" v-if="headerComponent" />

      <!-- Dynamic Navigation (if separate from header) -->
      <component :is="navComponent" v-if="navComponent" />

      <!-- Main Content -->
      <main class="flex-grow">
        <slot />
      </main>

      <!-- Dynamic Footer -->
      <component :is="footerComponent" v-if="footerComponent" />
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from "vue";

const { themeSlug, getComponentPath, getThemeComponent } = useThemeConfig();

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
