<template>
  <div class="w-full space-y-4">
    <form
      class="w-full p-2 sm:p-2.5 transition-all"
      :class="[
        containerFrameClass,
        stacked
          ? 'flex flex-col gap-2.5'
          : 'flex flex-col md:flex-row items-stretch md:items-center gap-2',
      ]"
      @submit.prevent="handleSearch"
    >
      <div
        class="flex items-center gap-2.5 flex-1 min-w-0 px-3 py-2"
        :class="stacked ? inputDividerClass : 'md:border-r ' + dividerBorderClass"
      >
        <svg
          class="w-4 h-4 shrink-0"
          :class="iconColorClass"
          fill="none"
          stroke="currentColor"
          viewBox="0 0 24 24"
        >
          <path
            stroke-linecap="round"
            stroke-linejoin="round"
            stroke-width="2"
            d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 104.5 4.5a7.5 7.5 0 0012.15 12.15z"
          />
        </svg>
        <input
          v-model="searchQuery"
          type="text"
          :placeholder="searchPlaceholder || 'Job title, keywords, or company'"
          class="w-full bg-transparent text-sm outline-none"
          :class="inputTextClass"
        />
      </div>

      <div
        class="flex items-center gap-2.5 flex-1 min-w-0 px-3 py-2"
        :class="showWorkMode && !stacked ? 'md:border-r ' + dividerBorderClass : ''"
      >
        <svg
          class="w-4 h-4 shrink-0"
          :class="iconColorClass"
          fill="none"
          stroke="currentColor"
          viewBox="0 0 24 24"
        >
          <path
            stroke-linecap="round"
            stroke-linejoin="round"
            stroke-width="2"
            d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z"
          />
          <path
            stroke-linecap="round"
            stroke-linejoin="round"
            stroke-width="2"
            d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"
          />
        </svg>
        <input
          v-model="locationQuery"
          type="text"
          :placeholder="locationPlaceholder || 'City, state, or remote'"
          class="w-full bg-transparent text-sm outline-none"
          :class="inputTextClass"
        />
      </div>

      <div v-if="showWorkMode" class="flex items-center px-3 py-2 shrink-0">
        <select
          v-model="workMode"
          class="bg-transparent text-xs font-semibold outline-none cursor-pointer"
          :class="inputTextClass"
          aria-label="Work Mode"
        >
          <option value="" class="text-slate-900">All Modes</option>
          <option value="remote" class="text-slate-900">Remote</option>
          <option value="hybrid" class="text-slate-900">Hybrid</option>
          <option value="onsite" class="text-slate-900">Onsite</option>
        </select>
      </div>

      <button
        type="submit"
        class="px-6 py-3 text-sm font-semibold shrink-0 cursor-pointer transition whitespace-nowrap"
        :class="submitButtonClass"
        :style="buttonStyle"
      >
        {{ buttonText || 'Find Jobs' }}
      </button>
    </form>

    <div
      v-if="showTrendingTags"
      class="flex flex-wrap items-center gap-2 text-xs"
      :class="centered ? 'justify-center' : ''"
    >
      <span class="font-medium" :class="darkSurface ? 'text-white/75' : 'text-slate-500'">
        Trending:
      </span>
      <NuxtLink
        v-for="tag in combinedTags"
        :key="tag.to"
        :to="tag.to"
        class="px-3 py-1 rounded-full transition font-medium"
        :class="tagChipClass"
      >
        {{ tag.label }}
      </NuxtLink>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { getButtonVariantClass, getInputVariantClass } from '~/utils/themeTokens';

const props = withDefaults(
  defineProps<{
    themeSlug?: string;
    variant?: 'floating' | 'pill' | 'bordered' | 'glass' | 'brutalist' | 'classic';
    darkSurface?: boolean;
    stacked?: boolean;
    centered?: boolean;
    showWorkMode?: boolean;
    showTrendingTags?: boolean;
    searchPlaceholder?: string;
    locationPlaceholder?: string;
    buttonText?: string;
    inputStyle?: string;
    buttonStyleVariant?: string;
    buttonStyle?: Record<string, string>;
  }>(),
  {
    themeSlug: 'default-theme',
    variant: 'floating',
    darkSurface: false,
    stacked: false,
    centered: false,
    showWorkMode: true,
    showTrendingTags: true,
    searchPlaceholder: 'Job title, skills, or company',
    locationPlaceholder: 'City, state, or remote',
    buttonText: 'Find Jobs',
    inputStyle: '',
    buttonStyleVariant: '',
    buttonStyle: () => ({}),
  },
);

const { searchQuery, locationQuery, workMode, quickFilters, handleSearch } = useJobSearchBar();
const { topIndustries } = usePortalPublicSummary();

const combinedTags = computed(() => {
  const industryTags = topIndustries.value.slice(0, 4).map((ind) => ({
    label: ind.name,
    to: `/jobs?industry_id=${ind.id}`,
  }));
  return [...industryTags, ...quickFilters.slice(0, 3)];
});

const containerFrameClass = computed(() => {
  if (props.inputStyle) {
    return getInputVariantClass(
      props.inputStyle,
      'bg-white border border-slate-200 rounded-xl shadow-lg',
    );
  }
  switch (props.variant) {
    case 'brutalist':
      return 'bg-white border-4 border-slate-950 rounded-none shadow-[6px_6px_0px_0px_rgba(15,23,42,1)]';
    case 'glass':
      return 'bg-slate-900/85 backdrop-blur-md border border-slate-700/80 rounded-2xl shadow-2xl';
    case 'pill':
      return 'bg-white border border-slate-200 rounded-full shadow-xl shadow-slate-900/10 px-4';
    case 'classic':
      return 'bg-white border-2 border-slate-300 rounded-sm shadow-sm';
    case 'bordered':
      return 'bg-white border border-slate-300 rounded-md shadow-sm';
    case 'floating':
    default:
      return 'bg-white border border-slate-200/90 rounded-2xl shadow-xl shadow-slate-950/10';
  }
});

const isGlassInput = computed(() => props.variant === 'glass');

const inputTextClass = computed(() =>
  isGlassInput.value ? 'text-white placeholder-slate-400' : 'text-slate-900 placeholder-slate-400',
);

const iconColorClass = computed(() => (isGlassInput.value ? 'text-primary-400' : 'text-slate-400'));

const dividerBorderClass = computed(() =>
  isGlassInput.value ? 'border-slate-700' : 'border-slate-200',
);

const inputDividerClass = computed(() =>
  isGlassInput.value ? 'border-b border-slate-700' : 'border-b border-slate-200',
);

const submitButtonClass = computed(() =>
  getButtonVariantClass(
    props.buttonStyleVariant || (props.variant === 'pill' ? 'pill' : ''),
    props.themeSlug,
  ),
);

const tagChipClass = computed(() => {
  if (props.darkSurface) {
    return 'bg-white/15 hover:bg-white/25 text-white border border-white/20 backdrop-blur-xs';
  }
  if (props.variant === 'brutalist') {
    return 'bg-white border-2 border-slate-950 text-slate-950 font-bold hover:bg-primary-600 hover:text-white rounded-none';
  }
  return 'bg-white/90 hover:bg-primary-50 text-slate-700 hover:text-primary-700 border border-slate-200 shadow-2xs';
});
</script>
