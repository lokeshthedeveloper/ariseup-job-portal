<template>
  <div :class="profile.tableWrapClass">
    <div
      v-if="
        title ||
        searchable ||
        sortOptions.length > 0 ||
        $slots.headerAction ||
        $slots.toolbarActions
      "
      class="px-5 sm:px-6 py-4 border-b flex flex-wrap items-center justify-between gap-3"
      :class="profile.dividerClass"
    >
      <div class="flex flex-wrap items-center gap-3">
        <div v-if="title">
          <h2 class="text-base sm:text-lg" :class="profile.headingClass">{{ title }}</h2>
          <p v-if="subtitle" class="text-xs mt-0.5" :class="profile.mutedTextClass">
            {{ subtitle }}
          </p>
        </div>
        <slot name="toolbarActions" />
      </div>

      <div class="flex flex-wrap items-center gap-2.5">
        <div v-if="searchable" class="relative">
          <svg
            class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"
            :class="profile.mutedTextClass"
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
          <input
            type="search"
            :value="searchQuery"
            :placeholder="searchPlaceholder"
            class="pl-9 pr-3 py-1.5 text-xs sm:text-sm w-44 sm:w-56 outline-none"
            :class="profile.inputClass"
            @input="$emit('update:searchQuery', ($event.target as HTMLInputElement).value)"
          />
        </div>

        <select
          v-if="sortOptions.length > 0"
          :value="sortBy"
          class="px-3 py-1.5 text-xs sm:text-sm outline-none"
          :class="profile.selectClass"
          @change="$emit('update:sortBy', ($event.target as HTMLSelectElement).value)"
        >
          <option v-for="opt in sortOptions" :key="opt.value" :value="opt.value">
            {{ opt.label }}
          </option>
        </select>

        <slot name="headerAction" />
      </div>
    </div>

    <div v-if="loading" class="p-6 space-y-3">
      <div
        v-for="row in skeletonRows"
        :key="row"
        class="h-10 w-full"
        :class="profile.skeletonClass"
      />
    </div>

    <div v-else-if="isEmpty" class="p-6">
      <slot name="empty">
        <ThemeEmptyState
          :theme-slug="slug"
          :title="emptyTitle"
          :description="emptyDescription"
          :action-label="emptyActionLabel"
          :action-to="emptyActionTo"
        />
      </slot>
    </div>

    <div v-else class="overflow-x-auto">
      <table class="min-w-full text-sm text-left border-collapse">
        <thead>
          <tr :class="profile.tableHeaderClass">
            <slot name="head" />
          </tr>
        </thead>
        <tbody>
          <slot />
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import ThemeEmptyState from '~/components/website/shared/ThemeEmptyState.vue';
import { getThemeProfile, normalizeThemeSlug } from '~/utils/themeTokens';

export interface TableSortOption {
  label: string;
  value: string;
}

interface Props {
  title?: string;
  subtitle?: string;
  loading?: boolean;
  isEmpty?: boolean;
  skeletonRows?: number;
  emptyTitle?: string;
  emptyDescription?: string;
  emptyActionLabel?: string;
  emptyActionTo?: string;
  searchable?: boolean;
  searchQuery?: string;
  searchPlaceholder?: string;
  sortOptions?: TableSortOption[];
  sortBy?: string;
  themeSlug?: string | null;
}

const props = withDefaults(defineProps<Props>(), {
  title: '',
  subtitle: '',
  loading: false,
  isEmpty: false,
  skeletonRows: 4,
  emptyTitle: 'No records found',
  emptyDescription: 'There are no items matching your current view.',
  emptyActionLabel: '',
  emptyActionTo: '',
  searchable: false,
  searchQuery: '',
  searchPlaceholder: 'Search...',
  sortOptions: () => [],
  sortBy: '',
  themeSlug: null,
});

defineEmits<{
  (e: 'update:searchQuery', value: string): void;
  (e: 'update:sortBy', value: string): void;
}>();

const { themeSlug: activeThemeSlug } = useThemeConfig();
const slug = computed(() => normalizeThemeSlug(props.themeSlug || activeThemeSlug.value));
const profile = computed(() => getThemeProfile(slug.value));
</script>
