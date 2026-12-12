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
      class="flex flex-wrap items-center text-xs"
      :class="[centered ? 'justify-center' : '', trendingStyleConfig.wrapperClass]"
    >
      <span :class="trendingStyleConfig.labelClass">
        {{ trendingStyleConfig.label }}
      </span>
      <template v-for="(tag, idx) in combinedTags" :key="tag.to">
        <NuxtLink :to="tag.to" :class="trendingStyleConfig.chipClass">
          {{ trendingStyleConfig.prefix }}{{ tag.label }}
        </NuxtLink>
        <span
          v-if="trendingStyleConfig.separator && idx < combinedTags.length - 1"
          :class="trendingStyleConfig.separatorClass"
        >
          {{ trendingStyleConfig.separator }}
        </span>
      </template>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import {
  getButtonVariantClass,
  getInputVariantClass,
  normalizeThemeSlug,
} from '~/utils/themeTokens';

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

const trendingStyleConfig = computed(() => {
  const theme = normalizeThemeSlug(props.themeSlug);
  const dark = props.darkSurface;

  switch (theme) {
    case 'dark-theme':
      return {
        wrapperClass: 'gap-2',
        label: '>_ queries:',
        labelClass: 'font-mono text-[11px] font-bold uppercase tracking-wider text-primary-400',
        chipClass:
          'px-2.5 py-1 rounded-md font-mono text-xs border border-slate-700/80 bg-slate-900/90 text-slate-300 hover:border-primary-400 hover:text-primary-300 transition',
        prefix: '#',
        separator: '',
        separatorClass: '',
      };
    case 'light-theme':
      return {
        wrapperClass: 'gap-x-3 gap-y-2',
        label: 'Popular searches:',
        labelClass: dark ? 'text-white/75 font-medium' : 'text-slate-400 font-medium',
        chipClass: dark
          ? 'font-medium text-white underline underline-offset-4 decoration-white/40 hover:decoration-primary-300 transition'
          : 'font-medium text-slate-600 hover:text-primary-700 underline underline-offset-4 decoration-primary-300/70 hover:decoration-primary-500 transition',
        prefix: '',
        separator: '·',
        separatorClass: dark ? 'text-white/40' : 'text-slate-300',
      };
    case 'corporate-theme':
      return {
        wrapperClass: 'gap-1.5',
        label: 'Departments:',
        labelClass: dark
          ? 'text-[11px] font-bold uppercase tracking-wider text-slate-300 mr-1'
          : 'text-[11px] font-bold uppercase tracking-wider text-slate-600 mr-1',
        chipClass: dark
          ? 'px-2.5 py-1 rounded-xs border border-white/25 bg-slate-900/60 text-white text-[11px] font-bold uppercase tracking-wide hover:bg-primary-700 hover:border-primary-500 transition'
          : 'px-2.5 py-1 rounded-xs border border-slate-300 bg-slate-100 text-slate-800 text-[11px] font-bold uppercase tracking-wide hover:bg-primary-700 hover:border-primary-700 hover:text-white transition',
        prefix: '',
        separator: '',
        separatorClass: '',
      };
    case 'creative':
      return {
        wrapperClass: 'gap-2',
        label: 'Explore Tracks ->',
        labelClass: dark
          ? 'text-[11px] font-extrabold uppercase tracking-widest text-primary-200'
          : 'text-[11px] font-extrabold uppercase tracking-widest text-primary-700',
        chipClass: dark
          ? 'px-3.5 py-1.5 rounded-2xl bg-gradient-to-r from-white/20 to-white/10 border border-white/30 text-white font-semibold hover:-translate-y-0.5 hover:from-white/30 hover:to-white/20 transition'
          : 'px-3.5 py-1.5 rounded-2xl bg-gradient-to-r from-primary-50 to-secondary-50 border border-primary-200 text-primary-800 font-semibold hover:-translate-y-0.5 hover:border-primary-400 transition',
        prefix: '',
        separator: '',
        separatorClass: '',
      };
    case 'bold':
      return {
        wrapperClass: 'gap-2',
        label: 'HOT ROLES',
        labelClass:
          'bg-amber-300 text-slate-950 border-2 border-slate-950 px-2 py-0.5 text-[11px] font-black uppercase tracking-widest',
        chipClass:
          'px-3 py-1 rounded-none bg-white text-slate-950 border-2 border-slate-950 shadow-[2px_2px_0px_0px_rgba(15,23,42,1)] text-[11px] font-black uppercase hover:bg-amber-300 transition',
        prefix: '',
        separator: '',
        separatorClass: '',
      };
    case 'classic':
      return {
        wrapperClass: 'gap-x-3 gap-y-1.5 font-serif',
        label: 'Featured Index:',
        labelClass: dark
          ? 'italic font-semibold text-primary-200'
          : 'italic font-semibold text-stone-600',
        chipClass: dark
          ? 'italic text-stone-200 hover:text-white underline-offset-4 hover:underline transition'
          : 'italic text-stone-700 hover:text-primary-800 underline-offset-4 hover:underline transition',
        prefix: '',
        separator: '•',
        separatorClass: dark ? 'text-stone-400' : 'text-stone-400',
      };
    case 'modern':
      return {
        wrapperClass: 'gap-1.5',
        label: 'Suggested',
        labelClass: dark
          ? 'px-2 py-0.5 rounded-md bg-white/15 text-white text-[11px] font-bold'
          : 'px-2 py-0.5 rounded-md bg-zinc-950 text-white text-[11px] font-bold',
        chipClass: dark
          ? 'px-2.5 py-1 rounded-lg bg-white/10 text-zinc-200 font-semibold hover:bg-white hover:text-zinc-950 transition'
          : 'px-2.5 py-1 rounded-lg bg-zinc-100 text-zinc-700 font-semibold hover:bg-zinc-950 hover:text-white transition',
        prefix: '',
        separator: '',
        separatorClass: '',
      };
    case 'professional':
      return {
        wrapperClass: 'gap-2',
        label: 'Focus Areas',
        labelClass: dark
          ? 'text-[11px] font-bold uppercase tracking-[0.16em] text-primary-300'
          : 'text-[11px] font-bold uppercase tracking-[0.16em] text-slate-500',
        chipClass: dark
          ? 'px-2.5 py-1 rounded-md border border-slate-700 border-l-2 border-l-primary-500 bg-slate-900/70 text-slate-200 font-semibold hover:bg-slate-800 hover:text-white transition'
          : 'px-2.5 py-1 rounded-md border border-slate-200 border-l-2 border-l-primary-500 bg-white text-slate-800 font-semibold hover:border-primary-600 hover:text-primary-700 transition',
        prefix: '',
        separator: '',
        separatorClass: '',
      };
    case 'default-theme':
    default:
      return {
        wrapperClass: 'gap-2',
        label: 'Trending:',
        labelClass: dark ? 'font-medium text-white/75' : 'font-medium text-slate-500',
        chipClass: dark
          ? 'px-3 py-1 rounded-full bg-white/15 hover:bg-white/25 text-white border border-white/20 backdrop-blur-xs font-medium transition'
          : 'px-3 py-1 rounded-full bg-white/90 hover:bg-primary-50 text-slate-700 hover:text-primary-700 border border-slate-200 font-medium shadow-2xs transition',
        prefix: '',
        separator: '',
        separatorClass: '',
      };
  }
});
</script>
