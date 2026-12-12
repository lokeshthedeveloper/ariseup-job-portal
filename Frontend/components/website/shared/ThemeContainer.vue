<template>
  <section :class="[bgClass, spacingClass, profile.fontClass, sectionFrameClass, customClass]">
    <div :class="containerClass">
      <slot />
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { useThemeConfig } from '~/composables/useThemeConfig';
import type { SectionWidthPreset } from '~/types/theme';
import {
  getLayoutContainerClass,
  getSectionFrameClass,
  getSectionSpacingClass,
  getThemeProfile,
} from '~/utils/themeTokens';

interface Props {
  themeSlug?: string | null;
  contentWidth?: SectionWidthPreset;
  spacing?: 'compact' | 'standard' | 'spacious' | 'none';
  surface?: 'page' | 'section' | 'alt' | 'transparent';
  customClass?: string;
}

const props = withDefaults(defineProps<Props>(), {
  themeSlug: null,
  contentWidth: '',
  spacing: 'standard',
  surface: 'section',
  customClass: '',
});

const { themeSlug: activeThemeSlug, layoutStructure } = useThemeConfig();

const profile = computed(() => getThemeProfile(props.themeSlug || activeThemeSlug.value));

const bgClass = computed(() => {
  if (props.surface === 'transparent') return '';
  if (props.surface === 'page') return profile.value.pageBgClass;
  if (props.surface === 'alt') return profile.value.altSectionBgClass;
  return profile.value.sectionBgClass;
});

const spacingClass = computed(() => {
  if (props.spacing === 'none') return '';
  return getSectionSpacingClass(props.spacing);
});

const containerClass = computed(() =>
  getLayoutContainerClass(layoutStructure.value, props.contentWidth),
);

const sectionFrameClass = computed(() =>
  getSectionFrameClass(layoutStructure.value, props.contentWidth),
);
</script>
