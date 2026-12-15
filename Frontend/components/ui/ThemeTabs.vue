<template>
  <div class="flex flex-wrap gap-2" :class="containerClass">
    <button
      v-for="tab in items"
      :key="tab.key"
      type="button"
      class="px-4 py-2 text-xs sm:text-sm transition cursor-pointer inline-flex items-center gap-2"
      :class="modelValue === tab.key ? profile.tabActiveClass : profile.tabInactiveClass"
      @click="$emit('update:modelValue', tab.key)"
    >
      <span>{{ tab.label }}</span>
      <span
        v-if="tab.badge !== undefined"
        class="px-1.5 py-0.5 text-[10px] font-bold leading-none rounded-full"
        :class="
          modelValue === tab.key
            ? 'bg-white/20 text-current'
            : profile.isDark
              ? 'bg-slate-800 text-slate-300'
              : 'bg-slate-100 text-slate-600'
        "
      >
        {{ tab.badge }}
      </span>
    </button>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { getThemeProfile, normalizeThemeSlug } from '~/utils/themeTokens';

export interface ThemeTabItem {
  key: string;
  label: string;
  badge?: string | number;
}

interface Props {
  items: ThemeTabItem[];
  modelValue: string;
  centered?: boolean;
  themeSlug?: string | null;
}

const props = withDefaults(defineProps<Props>(), {
  centered: false,
  themeSlug: null,
});

defineEmits<{
  (e: 'update:modelValue', value: string): void;
}>();

const { themeSlug: activeThemeSlug } = useThemeConfig();
const profile = computed(() =>
  getThemeProfile(normalizeThemeSlug(props.themeSlug || activeThemeSlug.value)),
);

const containerClass = computed(() => (props.centered ? 'justify-center' : 'justify-start'));
</script>
