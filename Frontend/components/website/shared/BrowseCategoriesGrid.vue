<template>
  <div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
      <div>
        <span :class="profile.kickerClass">Explore Specialties</span>
        <h2 class="text-2xl md:text-3xl mt-1" :class="profile.headingClass" :style="headingStyle">
          {{ headingText || 'Browse by category' }}
        </h2>
        <p
          v-if="subheadingText"
          class="text-sm mt-1"
          :class="profile.mutedTextClass"
          :style="subheadingStyle"
        >
          {{ subheadingText }}
        </p>
      </div>
      <NuxtLink
        to="/jobs"
        class="text-sm font-semibold text-primary-600 hover:underline shrink-0 inline-flex items-center gap-1"
      >
        All Categories &rarr;
      </NuxtLink>
    </div>

    <div
      v-if="topIndustries.length > 0"
      class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4"
    >
      <NuxtLink
        v-for="(cat, idx) in topIndustries"
        :key="cat.id"
        :to="`/jobs?industry_id=${cat.id}`"
        class="group p-5 transition-all flex flex-col justify-between gap-4"
        :class="getCategoryCardClass(idx)"
      >
        <div class="flex items-start justify-between gap-3">
          <div
            class="w-10 h-10 flex items-center justify-center shrink-0 transition"
            :class="getIconBoxClass(idx)"
          >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="1.8"
                d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"
              />
            </svg>
          </div>
          <span
            class="text-[11px] font-semibold px-2 py-0.5 rounded-full"
            :class="
              isFeaturedHighlight(idx)
                ? 'bg-white/15 text-white'
                : profile.isDark
                  ? 'bg-slate-800 text-slate-300'
                  : 'bg-slate-100 text-slate-600'
            "
          >
            {{ cat.active_jobs_count }} jobs
          </span>
        </div>

        <div class="space-y-1.5">
          <h3
            class="text-base font-bold leading-snug line-clamp-1"
            :class="
              isFeaturedHighlight(idx)
                ? 'text-white'
                : profile.isDark
                  ? 'text-white'
                  : 'text-slate-900'
            "
          >
            {{ cat.name }}
          </h3>
          <p
            class="text-xs font-semibold inline-flex items-center gap-1 transition-transform group-hover:translate-x-0.5"
            :class="
              isFeaturedHighlight(idx)
                ? 'text-primary-200'
                : profile.isDark
                  ? 'text-primary-400'
                  : 'text-primary-600'
            "
          >
            Explore Jobs &rsaquo;
          </p>
        </div>
      </NuxtLink>
    </div>

    <div v-else class="grid grid-cols-2 sm:grid-cols-4 gap-3">
      <NuxtLink
        v-for="qf in quickFilters"
        :key="qf.to"
        :to="qf.to"
        class="p-4 flex items-center justify-between gap-2 transition"
        :class="[cardClass, profile.cardHoverClass]"
      >
        <span class="text-sm font-bold" :class="profile.headingClass">{{ qf.label }}</span>
        <span class="text-xs font-semibold text-primary-600">&rarr;</span>
      </NuxtLink>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { getCardVariantClass, getThemeProfile } from '~/utils/themeTokens';

const props = withDefaults(
  defineProps<{
    themeSlug?: string;
    headingText?: string;
    subheadingText?: string;
    headingStyle?: Record<string, string>;
    subheadingStyle?: Record<string, string>;
    cardStyle?: string;
    highlightFirstCard?: boolean;
  }>(),
  {
    themeSlug: 'default-theme',
    headingText: 'Browse by category',
    subheadingText: 'Explore roles across industries and hiring departments.',
    headingStyle: () => ({}),
    subheadingStyle: () => ({}),
    cardStyle: '',
    highlightFirstCard: true,
  },
);

const profile = computed(() => getThemeProfile(props.themeSlug));
const cardClass = computed(() => getCardVariantClass(props.cardStyle, props.themeSlug));
const { topIndustries } = usePortalPublicSummary();
const { quickFilters } = useJobSearchBar();

const isFeaturedHighlight = (idx: number) =>
  props.highlightFirstCard && idx === 1 && !profile.value.isDark && props.themeSlug !== 'bold';

const getCategoryCardClass = (idx: number) => {
  if (isFeaturedHighlight(idx)) {
    return 'bg-slate-900 border border-slate-900 rounded-xl shadow-lg shadow-slate-900/15 hover:bg-primary-700 hover:border-primary-700';
  }
  return `${cardClass.value} ${profile.value.cardHoverClass}`;
};

const getIconBoxClass = (idx: number) => {
  if (isFeaturedHighlight(idx)) {
    return 'rounded-xl bg-white/15 text-white';
  }
  if (props.themeSlug === 'bold') {
    return 'rounded-none bg-slate-950 text-white';
  }
  if (profile.value.isDark) {
    return 'rounded-xl bg-primary-500/15 text-primary-400';
  }
  return 'rounded-xl bg-primary-50 text-primary-600 group-hover:bg-primary-600 group-hover:text-white';
};
</script>
