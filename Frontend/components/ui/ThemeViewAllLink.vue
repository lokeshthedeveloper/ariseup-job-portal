<template>
  <NuxtLink v-if="to" :to="to" :class="profile.viewAllClass">
    <span>{{ label }}</span>
    <span
      v-if="typeof count === 'number'"
      class="px-1.5 py-0.5 text-[10px] font-mono leading-none"
      :class="countClass"
    >
      {{ count }}
    </span>
    <span :class="arrowMotionClass">{{ arrowSymbol }}</span>
  </NuxtLink>
  <button v-else type="button" :class="profile.viewAllClass" @click="$emit('click')">
    <span>{{ label }}</span>
    <span
      v-if="typeof count === 'number'"
      class="px-1.5 py-0.5 text-[10px] font-mono leading-none"
      :class="countClass"
    >
      {{ count }}
    </span>
    <span :class="arrowMotionClass">{{ arrowSymbol }}</span>
  </button>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { getThemeProfile, normalizeThemeSlug } from '~/utils/themeTokens';

interface Props {
  to?: string;
  label?: string;
  count?: number;
  themeSlug?: string | null;
}

const props = withDefaults(defineProps<Props>(), {
  to: '',
  label: 'View All',
  count: undefined,
  themeSlug: null,
});

defineEmits<{
  (e: 'click'): void;
}>();

const { themeSlug: activeThemeSlug } = useThemeConfig();
const slug = computed(() => normalizeThemeSlug(props.themeSlug || activeThemeSlug.value));
const profile = computed(() => getThemeProfile(slug.value));

const arrowSymbol = computed(() => {
  if (slug.value === 'creative') return '↗';
  if (slug.value === 'dark-theme') return '[→]';
  return '→';
});

const arrowMotionClass = computed(() => {
  if (slug.value === 'default-theme' || slug.value === 'light-theme') {
    return 'transition-transform duration-150 group-hover:translate-x-0.5';
  }
  return '';
});

const countClass = computed(() => {
  if (slug.value === 'bold') return 'bg-slate-950 text-amber-300';
  if (slug.value === 'dark-theme') return 'bg-primary-500/25 text-primary-200 rounded';
  if (slug.value === 'modern') return 'bg-white/20 text-white rounded';
  if (slug.value === 'creative') return 'bg-white/25 text-white rounded-full';
  return profile.value.badgeClass;
});
</script>
