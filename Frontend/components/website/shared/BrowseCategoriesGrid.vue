<template>
  <div class="space-y-8">
    <!-- Theme-Distinct Section Header -->
    <div
      v-if="normalizedSlug === 'classic'"
      class="max-w-2xl space-y-2.5"
      :class="isCenteredHeader(true) ? 'text-center mx-auto' : 'text-left'"
    >
      <div
        class="inline-flex items-center gap-3"
        :class="isCenteredHeader(true) ? 'justify-center' : ''"
      >
        <span class="w-8 h-px bg-primary-700/40" />
        <span class="text-xs font-sans uppercase tracking-[0.22em] text-primary-700 font-semibold">
          Hiring Index
        </span>
        <span class="w-8 h-px bg-primary-700/40" />
      </div>
      <h2 class="text-3xl md:text-4xl font-serif font-bold text-stone-900" :style="headingStyle">
        {{ effectiveHeading }}
      </h2>
      <p
        v-if="effectiveSubheading"
        class="text-sm italic font-serif text-stone-600"
        :style="subheadingStyle"
      >
        {{ effectiveSubheading }}
      </p>
    </div>

    <div
      v-else-if="normalizedSlug === 'light-theme'"
      class="max-w-2xl space-y-2"
      :class="isCenteredHeader(true) ? 'text-center mx-auto' : 'text-left'"
    >
      <span
        class="inline-block px-3.5 py-1 rounded-full bg-sky-50 border border-sky-100 text-xs font-semibold text-primary-600"
      >
        Explore Specialties
      </span>
      <h2 class="text-2xl md:text-3xl" :class="profile.headingClass" :style="headingStyle">
        {{ effectiveHeading }}
      </h2>
      <p v-if="effectiveSubheading" class="text-sm text-slate-500" :style="subheadingStyle">
        {{ effectiveSubheading }}
      </p>
    </div>

    <div
      v-else-if="normalizedSlug !== 'modern'"
      class="flex gap-4"
      :class="
        isCenteredHeader(false)
          ? 'flex-col items-center text-center'
          : 'flex-col sm:flex-row sm:items-end justify-between text-left'
      "
    >
      <div>
        <span :class="profile.kickerClass">Explore Specialties</span>
        <h2 class="text-2xl md:text-3xl mt-1" :class="profile.headingClass" :style="headingStyle">
          {{ effectiveHeading }}
        </h2>
        <p
          v-if="effectiveSubheading"
          class="text-sm mt-1"
          :class="profile.mutedTextClass"
          :style="subheadingStyle"
        >
          {{ effectiveSubheading }}
        </p>
      </div>
      <NuxtLink
        to="/jobs"
        class="text-sm font-semibold shrink-0 inline-flex items-center gap-1 hover:underline"
        :class="
          normalizedSlug === 'bold' ? 'font-black uppercase text-slate-950' : 'text-primary-600'
        "
      >
        All Categories &rarr;
      </NuxtLink>
    </div>

    <!-- Category Directory Variations (distinct per theme) -->
    <template v-if="topIndustries.length > 0">
      <!-- 1. DARK THEME: Cyber-glass horizontal index rows -->
      <div
        v-if="normalizedSlug === 'dark-theme'"
        class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5"
      >
        <NuxtLink
          v-for="(cat, idx) in topIndustries"
          :key="cat.id"
          :to="`/jobs?industry_id=${cat.id}`"
          class="group rounded-xl bg-slate-950/85 border border-slate-800 hover:border-primary-400 p-4 flex items-center justify-between gap-3 transition"
          :class="cardFrameClass"
          :style="cardSurfaceStyle"
        >
          <div class="flex items-center gap-3 min-w-0">
            <span
              class="w-8 h-8 rounded-lg bg-primary-500/15 border border-primary-500/30 text-primary-300 font-mono text-xs font-bold flex items-center justify-center shrink-0"
            >
              {{ String(idx + 1).padStart(2, '0') }}
            </span>
            <div class="min-w-0">
              <h3 class="text-sm font-bold text-white truncate group-hover:text-primary-300">
                {{ cat.name }}
              </h3>
              <p class="text-[11px] font-mono text-slate-400">{{ cat.active_jobs_count }} active</p>
            </div>
          </div>
          <span class="text-slate-500 group-hover:text-primary-300 transition">&rarr;</span>
        </NuxtLink>
      </div>

      <!-- 2. LIGHT THEME: Floating pill-capsule cloud -->
      <div v-else-if="normalizedSlug === 'light-theme'" class="flex flex-wrap justify-center gap-3">
        <NuxtLink
          v-for="cat in topIndustries"
          :key="cat.id"
          :to="`/jobs?industry_id=${cat.id}`"
          class="group inline-flex items-center gap-3 rounded-full bg-white border border-sky-100 px-5 py-2.5 shadow-2xs hover:shadow-md hover:border-primary-300 transition"
          :class="cardFrameClass"
          :style="cardSurfaceStyle"
        >
          <span class="w-2.5 h-2.5 rounded-full bg-primary-500 group-hover:scale-125 transition" />
          <span class="text-sm font-semibold text-slate-800 group-hover:text-primary-700">
            {{ cat.name }}
          </span>
          <span
            class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-sky-50 text-sky-700 group-hover:bg-primary-600 group-hover:text-white transition"
          >
            {{ cat.active_jobs_count }}
          </span>
        </NuxtLink>
      </div>

      <!-- 3. CORPORATE THEME: Hairline bordered enterprise ledger matrix -->
      <div
        v-else-if="normalizedSlug === 'corporate-theme'"
        class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 bg-slate-300 border border-slate-300 gap-px"
      >
        <NuxtLink
          v-for="(cat, idx) in topIndustries"
          :key="cat.id"
          :to="`/jobs?industry_id=${cat.id}`"
          class="group bg-white hover:bg-primary-50/40 p-5 flex items-center justify-between gap-4 border-l-4 border-l-transparent hover:border-l-primary-700 transition"
          :class="cardFrameClass"
          :style="cardSurfaceStyle"
        >
          <div class="min-w-0">
            <span class="block text-[10px] font-bold uppercase tracking-[0.2em] text-slate-400">
              Unit {{ String(idx + 1).padStart(2, '0') }}
            </span>
            <h3 class="text-sm font-bold uppercase tracking-wide text-slate-900 truncate mt-0.5">
              {{ cat.name }}
            </h3>
          </div>
          <div class="flex items-center gap-3 shrink-0">
            <span class="text-xs font-bold text-primary-700 bg-slate-100 px-2.5 py-1">
              {{ cat.active_jobs_count }} Open
            </span>
            <span class="text-slate-400 group-hover:text-primary-700 transition">&rarr;</span>
          </div>
        </NuxtLink>
      </div>

      <!-- 4. CREATIVE THEME: Asymmetric vibrant bento masonry -->
      <div
        v-else-if="normalizedSlug === 'creative'"
        class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4"
      >
        <NuxtLink
          v-for="(cat, idx) in topIndustries"
          :key="cat.id"
          :to="`/jobs?industry_id=${cat.id}`"
          class="group p-5 transition-all flex flex-col justify-between gap-4 relative overflow-hidden"
          :class="[
            idx < 2
              ? idx === 0
                ? 'lg:col-span-6 rounded-[1.75rem] bg-gradient-to-br from-primary-600 to-secondary-600 text-white shadow-lg hover:-translate-y-0.5'
                : 'lg:col-span-6 rounded-[1.75rem] bg-gradient-to-br from-slate-900 to-primary-800 text-white shadow-lg hover:-translate-y-0.5'
              : 'lg:col-span-3 rounded-3xl bg-white border-2 border-primary-100 hover:border-primary-400 hover:-translate-y-0.5',
            cardFrameClass,
          ]"
          :style="cardSurfaceStyle"
        >
          <div class="flex items-center justify-between gap-2">
            <span
              class="w-10 h-10 rounded-2xl text-xs font-black flex items-center justify-center shrink-0"
              :class="
                idx < 2
                  ? 'bg-white/20 text-white backdrop-blur-xs'
                  : 'bg-gradient-to-br from-primary-100 to-secondary-100 text-primary-700'
              "
            >
              {{ cat.name.slice(0, 2).toUpperCase() }}
            </span>
            <span
              class="px-2.5 py-1 rounded-full text-[11px] font-bold"
              :class="idx < 2 ? 'bg-white/20 text-white' : 'bg-primary-50 text-primary-700'"
            >
              {{ cat.active_jobs_count }} openings
            </span>
          </div>
          <div>
            <h3
              class="font-extrabold line-clamp-1"
              :class="idx < 2 ? 'text-xl text-white' : 'text-base text-slate-900'"
            >
              {{ cat.name }}
            </h3>
            <p
              class="text-xs font-semibold mt-1"
              :class="idx < 2 ? 'text-white/80' : 'text-primary-600'"
            >
              Explore Track &rarr;
            </p>
          </div>
        </NuxtLink>
      </div>

      <!-- 5. BOLD THEME: Brutalist black-shadowed invert tiles -->
      <div
        v-else-if="normalizedSlug === 'bold'"
        class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4"
      >
        <NuxtLink
          v-for="(cat, idx) in topIndustries"
          :key="cat.id"
          :to="`/jobs?industry_id=${cat.id}`"
          class="group border-4 border-slate-950 p-5 shadow-[6px_6px_0px_0px_rgba(15,23,42,1)] hover:translate-x-0.5 hover:translate-y-0.5 hover:shadow-none transition flex flex-col justify-between gap-4"
          :class="[
            idx === 0
              ? 'bg-amber-300 text-slate-950 hover:bg-slate-950 hover:text-amber-300'
              : 'bg-white text-slate-950 hover:bg-slate-950 hover:text-white',
            cardFrameClass,
          ]"
          :style="cardSurfaceStyle"
        >
          <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-black uppercase tracking-widest opacity-60">
              // {{ String(idx + 1).padStart(2, '0') }}
            </span>
            <span
              class="px-2 py-0.5 text-xs font-black uppercase bg-slate-950 text-white group-hover:bg-amber-300 group-hover:text-slate-950"
            >
              {{ cat.active_jobs_count }} JOBS
            </span>
          </div>
          <div class="flex items-end justify-between gap-2">
            <h3 class="text-lg font-black uppercase leading-tight line-clamp-1">
              {{ cat.name }}
            </h3>
            <span class="text-xl font-black">&rarr;</span>
          </div>
        </NuxtLink>
      </div>

      <!-- 6. CLASSIC THEME: Framed Heritage Editorial 3-column index cards -->
      <div v-else-if="normalizedSlug === 'classic'" class="space-y-8">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
          <NuxtLink
            v-for="(cat, idx) in topIndustries"
            :key="cat.id"
            :to="`/jobs?industry_id=${cat.id}`"
            class="group relative rounded-lg bg-white border border-stone-200 p-5 shadow-sm hover:shadow-md hover:border-primary-700 hover:-translate-y-0.5 transition-all flex flex-col justify-between gap-4 overflow-hidden"
            :class="cardFrameClass"
            :style="cardSurfaceStyle"
          >
            <div
              class="absolute inset-x-0 top-0 h-0.5 bg-stone-200 group-hover:bg-primary-700 transition-colors"
            />
            <div class="flex items-start justify-between gap-3 pt-0.5">
              <div class="flex items-center gap-2.5">
                <span
                  class="w-10 h-10 rounded-md bg-stone-100 border border-stone-200 text-primary-700 flex items-center justify-center shrink-0 group-hover:bg-primary-700 group-hover:text-white group-hover:border-primary-700 transition"
                >
                  <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="1.8"
                      d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"
                    />
                  </svg>
                </span>
                <span class="font-serif italic text-xs text-stone-400">
                  No. {{ String(idx + 1).padStart(2, '0') }}
                </span>
              </div>
              <span
                class="px-2.5 py-0.5 rounded-sm text-[11px] font-sans font-semibold border transition shrink-0"
                :class="
                  cat.active_jobs_count > 0
                    ? 'bg-primary-50/80 text-primary-800 border-primary-200'
                    : 'bg-stone-100 text-stone-600 border-stone-200'
                "
              >
                {{ cat.active_jobs_count }} open
              </span>
            </div>

            <div>
              <h3
                class="font-serif font-bold text-lg text-stone-900 group-hover:text-primary-700 transition leading-snug line-clamp-1"
              >
                {{ cat.name }}
              </h3>
              <p class="text-xs font-sans text-stone-500 mt-1">
                {{
                  cat.active_jobs_count === 1
                    ? '1 verified position available'
                    : `${cat.active_jobs_count} open positions available`
                }}
              </p>
            </div>

            <div
              class="pt-3 border-t border-stone-200 flex items-center justify-between text-xs font-sans font-semibold"
            >
              <span class="text-stone-500">Practice Index</span>
              <span
                class="text-primary-700 inline-flex items-center gap-1 group-hover:translate-x-0.5 transition-transform"
              >
                Explore Roles &rarr;
              </span>
            </div>
          </NuxtLink>
        </div>

        <div class="text-center">
          <NuxtLink
            to="/jobs"
            class="inline-flex items-center gap-2 px-6 py-2.5 rounded-md border border-stone-300 bg-white hover:bg-primary-700 hover:border-primary-700 hover:text-white text-xs font-sans font-bold uppercase tracking-widest text-stone-800 shadow-sm transition"
          >
            View Complete Directory &rarr;
          </NuxtLink>
        </div>
      </div>

      <!-- 7. MODERN THEME: 4/8 Asymmetric editorial split + clean monochrome strips -->
      <div
        v-else-if="normalizedSlug === 'modern'"
        class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start"
      >
        <div
          class="lg:col-span-4 space-y-4"
          :class="isCenteredHeader(false) ? 'text-center' : 'text-left'"
        >
          <span :class="profile.kickerClass">Explore Specialties</span>
          <h2 class="text-3xl leading-tight" :class="profile.headingClass" :style="headingStyle">
            {{ effectiveHeading }}
          </h2>
          <p v-if="effectiveSubheading" class="text-sm text-zinc-500" :style="subheadingStyle">
            {{ effectiveSubheading }}
          </p>
          <NuxtLink
            to="/jobs"
            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-zinc-950 hover:bg-primary-600 text-white text-xs font-bold transition"
          >
            All Disciplines &rarr;
          </NuxtLink>
        </div>

        <div class="lg:col-span-8 grid grid-cols-1 sm:grid-cols-2 gap-2.5">
          <NuxtLink
            v-for="cat in topIndustries"
            :key="cat.id"
            :to="`/jobs?industry_id=${cat.id}`"
            class="group flex items-center justify-between gap-3 rounded-2xl bg-zinc-50 hover:bg-white border border-zinc-200/80 hover:border-zinc-950 px-4 py-3.5 transition"
            :class="cardFrameClass"
            :style="cardSurfaceStyle"
          >
            <div class="flex items-center gap-3 min-w-0">
              <span
                class="w-9 h-9 rounded-xl bg-white border border-zinc-200 text-zinc-900 font-bold text-xs flex items-center justify-center shrink-0 group-hover:bg-primary-600 group-hover:text-white group-hover:border-primary-600 transition"
              >
                {{ cat.name.slice(0, 2).toUpperCase() }}
              </span>
              <span class="text-sm font-bold text-zinc-900 truncate">{{ cat.name }}</span>
            </div>
            <span
              class="text-xs font-semibold text-zinc-500 bg-white border border-zinc-200 rounded-full px-2.5 py-0.5 shrink-0"
            >
              {{ cat.active_jobs_count }}
            </span>
          </NuxtLink>
        </div>
      </div>

      <!-- 8. PROFESSIONAL THEME: 3-column left-accented executive practice cards -->
      <div
        v-else-if="normalizedSlug === 'professional'"
        class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5"
      >
        <NuxtLink
          v-for="cat in topIndustries"
          :key="cat.id"
          :to="`/jobs?industry_id=${cat.id}`"
          class="group bg-white border border-slate-200 border-l-4 border-l-primary-600 rounded-r-xl p-5 shadow-xs hover:shadow-md flex items-center justify-between gap-4 transition"
          :class="cardFrameClass"
          :style="cardSurfaceStyle"
        >
          <div class="min-w-0">
            <span class="text-[10px] font-bold uppercase tracking-[0.18em] text-slate-400">
              Practice Area
            </span>
            <h3 class="text-base font-bold text-slate-900 truncate group-hover:text-primary-700">
              {{ cat.name }}
            </h3>
            <p class="text-xs text-slate-500 mt-0.5">Browse verified openings &rarr;</p>
          </div>
          <span
            class="px-3 py-1 rounded-lg bg-slate-100 text-slate-700 text-xs font-bold shrink-0 group-hover:bg-primary-50 group-hover:text-primary-700 transition"
          >
            {{ cat.active_jobs_count }}
          </span>
        </NuxtLink>
      </div>

      <!-- 9. DEFAULT THEME: Signature 5-column icon cards with dark featured spotlight -->
      <div v-else class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4">
        <NuxtLink
          v-for="(cat, idx) in topIndustries"
          :key="cat.id"
          :to="`/jobs?industry_id=${cat.id}`"
          class="group p-5 transition-all flex flex-col justify-between gap-4"
          :class="[getCategoryCardClass(idx), cardFrameClass]"
          :style="cardSurfaceStyle"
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
                isFeaturedHighlight(idx) ? 'bg-white/15 text-white' : 'bg-slate-100 text-slate-600'
              "
            >
              {{ cat.active_jobs_count }} jobs
            </span>
          </div>

          <div class="space-y-1.5">
            <h3
              class="text-base font-bold leading-snug line-clamp-1"
              :class="isFeaturedHighlight(idx) ? 'text-white' : 'text-slate-900'"
            >
              {{ cat.name }}
            </h3>
            <p
              class="text-xs font-semibold inline-flex items-center gap-1 transition-transform group-hover:translate-x-0.5"
              :class="isFeaturedHighlight(idx) ? 'text-primary-200' : 'text-primary-600'"
            >
              Explore Jobs &rsaquo;
            </p>
          </div>
        </NuxtLink>
      </div>
    </template>

    <div v-else class="grid grid-cols-2 sm:grid-cols-4 gap-3">
      <NuxtLink
        v-for="qf in quickFilters"
        :key="qf.to"
        :to="qf.to"
        class="p-4 flex items-center justify-between gap-2 transition"
        :class="[cardClass, profile.cardHoverClass, cardFrameClass]"
        :style="cardSurfaceStyle"
      >
        <span class="text-sm font-bold" :class="profile.headingClass">{{ qf.label }}</span>
        <span class="text-xs font-semibold text-primary-600">&rarr;</span>
      </NuxtLink>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { getCardVariantClass, getThemeProfile, normalizeThemeSlug } from '~/utils/themeTokens';

const props = withDefaults(
  defineProps<{
    themeSlug?: string;
    headingText?: string;
    subheadingText?: string;
    defaultHeading?: string;
    defaultSubheading?: string;
    headingStyle?: Record<string, string>;
    subheadingStyle?: Record<string, string>;
    cardStyle?: string;
    cardSurfaceStyle?: Record<string, string>;
    cardFrameClass?: string;
    highlightFirstCard?: boolean;
    textAlignment?: '' | 'left' | 'center';
  }>(),
  {
    themeSlug: 'default-theme',
    headingText: '',
    subheadingText: '',
    defaultHeading: 'Browse by category',
    defaultSubheading: 'Explore roles across industries and hiring departments.',
    headingStyle: () => ({}),
    subheadingStyle: () => ({}),
    cardStyle: '',
    cardSurfaceStyle: () => ({}),
    cardFrameClass: '',
    highlightFirstCard: true,
    textAlignment: '',
  },
);

const LEGACY_BANNER_HEADINGS = new Set([
  'Find Your Dream Job Today',
  'Search Open Positions',
  'Search By Department',
  'Directory Requisition Search',
  'Find Your Creative Match',
  'Cut the Noise. Find the Role.',
  'Search the Role Index',
  'Search Open Roles',
  'Search Executive & Specialist Roles',
]);

const LEGACY_BANNER_SUBHEADINGS = new Set([
  'Connect with verified employers and explore roles matched to your skills.',
  'Refine openings by job role, location, or remote flexibility.',
]);

const effectiveHeading = computed(() => {
  const raw = (props.headingText || '').trim();
  if (!raw || LEGACY_BANNER_HEADINGS.has(raw)) return props.defaultHeading || 'Browse by category';
  return raw;
});

const effectiveSubheading = computed(() => {
  const raw = (props.subheadingText || '').trim();
  if (!raw || LEGACY_BANNER_SUBHEADINGS.has(raw)) return props.defaultSubheading || '';
  return raw;
});

const normalizedSlug = computed(() => normalizeThemeSlug(props.themeSlug));
const isCenteredHeader = (defaultCentered = false): boolean => {
  if (props.textAlignment === 'center') return true;
  if (props.textAlignment === 'left') return false;
  return defaultCentered;
};
const profile = computed(() => getThemeProfile(normalizedSlug.value));
const cardClass = computed(() => getCardVariantClass(props.cardStyle, normalizedSlug.value));
const { topIndustries } = usePortalPublicSummary();
const { quickFilters } = useJobSearchBar();

const isFeaturedHighlight = (idx: number) =>
  props.highlightFirstCard && idx === 1 && !profile.value.isDark && normalizedSlug.value !== 'bold';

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
  return 'rounded-xl bg-primary-50 text-primary-600 group-hover:bg-primary-600 group-hover:text-white';
};
</script>
