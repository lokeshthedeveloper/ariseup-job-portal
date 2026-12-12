<template>
  <div class="text-center py-12 px-6" :class="profile.surfaceClass">
    <div
      class="w-12 h-12 mx-auto mb-4 flex items-center justify-center rounded-xl"
      :class="profile.badgeClass"
    >
      <svg
        v-if="icon === 'search'"
        class="w-6 h-6"
        fill="none"
        stroke="currentColor"
        viewBox="0 0 24 24"
      >
        <path
          stroke-linecap="round"
          stroke-linejoin="round"
          stroke-width="2"
          d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
        />
      </svg>
      <svg
        v-else-if="icon === 'building'"
        class="w-6 h-6"
        fill="none"
        stroke="currentColor"
        viewBox="0 0 24 24"
      >
        <path
          stroke-linecap="round"
          stroke-linejoin="round"
          stroke-width="2"
          d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"
        />
      </svg>
      <svg v-else class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path
          stroke-linecap="round"
          stroke-linejoin="round"
          stroke-width="2"
          d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"
        />
      </svg>
    </div>

    <h3 class="text-lg mb-1" :class="profile.headingClass">{{ title }}</h3>
    <p v-if="description" class="text-sm max-w-md mx-auto mb-5" :class="profile.mutedTextClass">
      {{ description }}
    </p>

    <ThemeButton
      v-if="actionLabel && actionTo"
      :to="actionTo"
      :theme-slug="themeSlug"
      variant="primary"
      size="sm"
    >
      {{ actionLabel }}
    </ThemeButton>
    <ThemeButton
      v-else-if="actionLabel"
      :theme-slug="themeSlug"
      variant="primary"
      size="sm"
      @click="$emit('action')"
    >
      {{ actionLabel }}
    </ThemeButton>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { useThemeConfig } from '~/composables/useThemeConfig';
import { getThemeProfile } from '~/utils/themeTokens';
import ThemeButton from './ThemeButton.vue';

interface Props {
  title: string;
  description?: string;
  icon?: 'search' | 'briefcase' | 'building' | 'document' | 'users';
  actionLabel?: string;
  actionTo?: string;
  themeSlug?: string | null;
}

const props = withDefaults(defineProps<Props>(), {
  description: '',
  icon: 'briefcase',
  actionLabel: '',
  actionTo: '',
  themeSlug: null,
});

defineEmits<{
  (e: 'action'): void;
}>();

const { themeSlug: activeThemeSlug } = useThemeConfig();
const profile = computed(() => getThemeProfile(props.themeSlug || activeThemeSlug.value));
</script>
