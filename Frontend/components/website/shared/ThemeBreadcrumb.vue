<template>
  <nav aria-label="Breadcrumb" class="mb-2">
    <ol class="flex items-center flex-wrap gap-1.5 text-xs font-medium">
      <li v-for="(item, idx) in items" :key="`${item.label}-${idx}`" class="flex items-center">
        <span v-if="idx > 0" class="mx-2 opacity-50" :class="profile.mutedTextClass">/</span>
        <NuxtLink
          v-if="item.to && idx < items.length - 1"
          :to="item.to"
          class="hover:underline transition"
          :class="profile.mutedTextClass"
        >
          {{ item.label }}
        </NuxtLink>
        <span v-else :class="profile.bodyTextClass" class="font-semibold">
          {{ item.label }}
        </span>
      </li>
    </ol>
  </nav>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { useThemeConfig } from '~/composables/useThemeConfig';
import { getThemeProfile } from '~/utils/themeTokens';

export interface BreadcrumbItem {
  label: string;
  to?: string;
}

interface Props {
  items: BreadcrumbItem[];
  themeSlug?: string | null;
}

const props = withDefaults(defineProps<Props>(), {
  themeSlug: null,
});

const { themeSlug: activeThemeSlug } = useThemeConfig();
const profile = computed(() => getThemeProfile(props.themeSlug || activeThemeSlug.value));
</script>
