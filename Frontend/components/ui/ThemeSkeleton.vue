<template>
  <div v-if="variant === 'stats'" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
    <div v-for="idx in count" :key="idx" class="p-5 space-y-3" :class="profile.cardClass">
      <div class="h-3 w-24" :class="profile.skeletonClass" />
      <div class="h-8 w-20" :class="profile.skeletonClass" />
      <div class="h-3 w-32" :class="profile.skeletonClass" />
    </div>
  </div>

  <div v-else-if="variant === 'table'" class="p-6 space-y-3" :class="profile.tableWrapClass">
    <div v-for="idx in count" :key="idx" class="h-11 w-full" :class="profile.skeletonClass" />
  </div>

  <div v-else-if="variant === 'form'" class="p-6 space-y-4" :class="profile.cardClass">
    <div class="h-6 w-1/3" :class="profile.skeletonClass" />
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <div v-for="idx in count" :key="idx" class="h-10 w-full" :class="profile.skeletonClass" />
    </div>
  </div>

  <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
    <div v-for="idx in count" :key="idx" class="p-6 space-y-3" :class="profile.cardClass">
      <div class="h-5 w-2/3" :class="profile.skeletonClass" />
      <div class="h-4 w-full" :class="profile.skeletonClass" />
      <div class="h-4 w-1/2" :class="profile.skeletonClass" />
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { getThemeProfile, normalizeThemeSlug } from '~/utils/themeTokens';

interface Props {
  variant?: 'cards' | 'table' | 'stats' | 'form';
  count?: number;
  themeSlug?: string | null;
}

const props = withDefaults(defineProps<Props>(), {
  variant: 'cards',
  count: 4,
  themeSlug: null,
});

const { themeSlug: activeThemeSlug } = useThemeConfig();
const profile = computed(() =>
  getThemeProfile(normalizeThemeSlug(props.themeSlug || activeThemeSlug.value)),
);
</script>
