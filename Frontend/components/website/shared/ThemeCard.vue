<template>
  <div :class="[resolvedCardClass, hoverable ? profile.cardHoverClass : '', paddingClass]">
    <slot />
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { useThemeConfig } from '~/composables/useThemeConfig';
import { getCardVariantClass, getThemeProfile } from '~/utils/themeTokens';

interface Props {
  themeSlug?: string | null;
  cardStyle?: 'default' | 'flat' | 'bordered' | 'glass' | 'elevated';
  hoverable?: boolean;
  padding?: 'none' | 'sm' | 'md' | 'lg';
}

const props = withDefaults(defineProps<Props>(), {
  themeSlug: null,
  cardStyle: undefined,
  hoverable: true,
  padding: 'md',
});

const { themeSlug: activeThemeSlug } = useThemeConfig();

const effectiveSlug = computed(() => props.themeSlug || activeThemeSlug.value);
const profile = computed(() => getThemeProfile(effectiveSlug.value));

const resolvedCardClass = computed(() => getCardVariantClass(props.cardStyle, effectiveSlug.value));

const paddingClass = computed(() => {
  switch (props.padding) {
    case 'none':
      return '';
    case 'sm':
      return 'p-4';
    case 'lg':
      return 'p-8';
    default:
      return 'p-6';
  }
});
</script>
