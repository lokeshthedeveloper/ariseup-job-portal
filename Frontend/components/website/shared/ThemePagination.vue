<template>
  <nav
    v-if="lastPage > 1"
    aria-label="Pagination"
    class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-6 border-t"
    :class="profile.dividerClass"
  >
    <p class="text-xs font-medium" :class="profile.mutedTextClass">
      Page <span :class="profile.headingClass">{{ currentPage }}</span> of {{ lastPage }}
      <span v-if="typeof total === 'number'">({{ total }} results)</span>
    </p>

    <div class="inline-flex items-center gap-1.5 flex-wrap">
      <button
        type="button"
        :disabled="currentPage <= 1"
        class="px-3 py-1.5 text-xs font-semibold transition disabled:opacity-40 disabled:cursor-not-allowed"
        :class="profile.outlineBtnClass"
        @click="$emit('change', currentPage - 1)"
      >
        Previous
      </button>

      <button
        v-for="page in visiblePages"
        :key="page"
        type="button"
        class="min-w-8 px-3 py-1.5 text-xs font-semibold transition"
        :class="page === currentPage ? profile.primaryBtnClass : profile.outlineBtnClass"
        @click="$emit('change', page)"
      >
        {{ page }}
      </button>

      <button
        type="button"
        :disabled="currentPage >= lastPage"
        class="px-3 py-1.5 text-xs font-semibold transition disabled:opacity-40 disabled:cursor-not-allowed"
        :class="profile.outlineBtnClass"
        @click="$emit('change', currentPage + 1)"
      >
        Next
      </button>
    </div>
  </nav>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { useThemeConfig } from '~/composables/useThemeConfig';
import { getThemeProfile } from '~/utils/themeTokens';

interface Props {
  currentPage: number;
  lastPage: number;
  total?: number;
  themeSlug?: string | null;
}

const props = withDefaults(defineProps<Props>(), {
  total: undefined,
  themeSlug: null,
});

defineEmits<{
  (e: 'change', page: number): void;
}>();

const { themeSlug: activeThemeSlug } = useThemeConfig();
const profile = computed(() => getThemeProfile(props.themeSlug || activeThemeSlug.value));

const visiblePages = computed(() => {
  const pages: number[] = [];
  const start = Math.max(1, props.currentPage - 2);
  const end = Math.min(props.lastPage, props.currentPage + 2);
  for (let p = start; p <= end; p++) {
    pages.push(p);
  }
  return pages;
});
</script>
