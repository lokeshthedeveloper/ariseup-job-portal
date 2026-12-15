<template>
  <span
    class="inline-flex items-center gap-1.5 px-2.5 py-0.5 text-xs font-semibold capitalize"
    :class="toneClass"
  >
    <span v-if="dot" class="w-1.5 h-1.5 rounded-full bg-current opacity-85" />
    <slot>{{ label }}</slot>
  </span>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { getThemeProfile, normalizeThemeSlug } from '~/utils/themeTokens';

interface Props {
  label?: string;
  tone?: 'success' | 'warning' | 'danger' | 'info' | 'neutral' | 'primary';
  dot?: boolean;
  themeSlug?: string | null;
}

const props = withDefaults(defineProps<Props>(), {
  label: '',
  tone: 'neutral',
  dot: false,
  themeSlug: null,
});

const { themeSlug: activeThemeSlug } = useThemeConfig();
const profile = computed(() =>
  getThemeProfile(normalizeThemeSlug(props.themeSlug || activeThemeSlug.value)),
);

const toneClass = computed(() => {
  switch (props.tone) {
    case 'success':
      return profile.value.statusSuccessClass;
    case 'warning':
      return profile.value.statusWarningClass;
    case 'danger':
      return profile.value.statusDangerClass;
    case 'info':
      return profile.value.statusInfoClass;
    case 'primary':
      return profile.value.badgeClass;
    default:
      return profile.value.statusNeutralClass;
  }
});
</script>
