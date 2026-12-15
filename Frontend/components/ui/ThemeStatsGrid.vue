<template>
  <div class="grid" :class="[gridLayoutClass, densityGapClass]">
    <!-- 1. BOLD THEME: High-contrast alternating neo-brutalist metric posters -->
    <template v-if="slug === 'bold'">
      <article
        v-for="(item, idx) in items"
        :key="item.key || item.label"
        class="border-4 border-slate-950 p-5 flex flex-col justify-between transition-all duration-150 hover:-translate-x-0.5 hover:-translate-y-0.5"
        :class="
          idx % 3 === 1
            ? 'bg-amber-300 text-slate-950 shadow-[6px_6px_0px_0px_rgba(15,23,42,1)]'
            : idx % 3 === 2
              ? 'bg-slate-950 text-white shadow-[6px_6px_0px_0px_rgb(var(--color-primary-600))]'
              : 'bg-white text-slate-950 shadow-[6px_6px_0px_0px_rgba(15,23,42,1)]'
        "
      >
        <div class="flex items-center justify-between gap-2">
          <span
            class="px-2 py-0.5 text-[10px] font-black uppercase tracking-widest"
            :class="idx % 3 === 2 ? 'bg-amber-300 text-slate-950' : 'bg-slate-950 text-white'"
          >
            {{ item.label }}
          </span>
          <span class="font-mono text-xs font-black opacity-60">
            #{{ String(idx + 1).padStart(2, '0') }}
          </span>
        </div>
        <p class="mt-4 text-4xl font-black tracking-tight tabular-nums leading-none">
          {{ item.value }}
        </p>
        <p
          v-if="item.caption && !compact"
          class="mt-3 pt-2 border-t-2 text-xs font-bold"
          :class="
            idx % 3 === 2 ? 'border-white/25 text-slate-300' : 'border-slate-950/25 text-slate-800'
          "
        >
          {{ item.caption }}
        </p>
      </article>
    </template>

    <!-- 2. DARK THEME: Obsidian command telemetry tiles with ambient glow -->
    <template v-else-if="slug === 'dark-theme'">
      <article
        v-for="(item, idx) in items"
        :key="item.key || item.label"
        class="relative overflow-hidden rounded-2xl bg-slate-900 border border-slate-800 p-5 shadow-lg shadow-black/40 hover:border-primary-500/50 transition-all duration-200"
      >
        <div
          class="pointer-events-none absolute -top-12 -right-12 w-28 h-28 rounded-full blur-2xl opacity-25"
          :class="idx % 2 === 0 ? 'bg-primary-500' : 'bg-secondary-500'"
        />
        <div class="relative z-10 flex items-center justify-between gap-2">
          <p class="text-[11px] font-mono font-bold uppercase tracking-widest text-slate-400">
            {{ item.label }}
          </p>
          <span class="w-2 h-2 rounded-full" :class="dotAccentClass(item.accent)" />
        </div>
        <p
          class="relative z-10 mt-3 text-3xl font-bold tabular-nums"
          :class="valueToneClass(item.accent, true)"
        >
          {{ item.value }}
        </p>
        <p v-if="item.caption && !compact" class="relative z-10 mt-2 text-xs text-slate-400">
          {{ item.caption }}
        </p>
      </article>
    </template>

    <!-- 3. CREATIVE THEME: Gradient halo studio cards -->
    <template v-else-if="slug === 'creative'">
      <article
        v-for="(item, idx) in items"
        :key="item.key || item.label"
        class="relative overflow-hidden rounded-[1.75rem] border-2 border-primary-100 bg-white p-6 shadow-md shadow-primary-900/5 hover:-translate-y-1 hover:border-secondary-300 transition-all duration-200"
      >
        <div
          class="pointer-events-none absolute -bottom-10 -right-10 w-32 h-32 rounded-full opacity-20 blur-xl"
          :class="
            idx % 2 === 0
              ? 'bg-gradient-to-tr from-primary-500 to-secondary-400'
              : 'bg-gradient-to-tr from-secondary-500 to-amber-400'
          "
        />
        <div class="relative z-10 flex items-start justify-between gap-3">
          <span
            class="inline-flex px-3 py-1 rounded-full text-[11px] font-extrabold uppercase tracking-wider bg-gradient-to-r from-primary-50 to-secondary-50 text-primary-700"
          >
            {{ item.label }}
          </span>
          <span
            class="w-8 h-8 rounded-2xl flex items-center justify-center text-xs font-extrabold text-white bg-gradient-to-br from-primary-600 to-secondary-600 shadow-sm"
          >
            {{ idx + 1 }}
          </span>
        </div>
        <p
          class="relative z-10 mt-4 text-3xl font-extrabold tracking-tight text-slate-950 tabular-nums"
        >
          {{ item.value }}
        </p>
        <p v-if="item.caption && !compact" class="relative z-10 mt-2 text-xs text-slate-500">
          {{ item.caption }}
        </p>
      </article>
    </template>

    <!-- 4. CORPORATE THEME: Indexed executive grid cells -->
    <template v-else-if="slug === 'corporate-theme'">
      <article
        v-for="(item, idx) in items"
        :key="item.key || item.label"
        class="bg-white border border-slate-300 border-t-4 border-t-primary-700 rounded-xs p-5 flex flex-col justify-between transition-colors duration-150 hover:border-slate-500"
      >
        <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-200">
          <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-slate-600">
            {{ item.label }}
          </p>
          <span class="font-mono text-[10px] font-bold text-slate-400">
            METRIC-{{ String(idx + 1).padStart(2, '0') }}
          </span>
        </div>
        <p class="mt-3 text-3xl font-bold tracking-normal text-slate-950 tabular-nums">
          {{ item.value }}
        </p>
        <p v-if="item.caption && !compact" class="mt-2 text-xs text-slate-500">
          {{ item.caption }}
        </p>
      </article>
    </template>

    <!-- 5. CLASSIC THEME: Ruled editorial folio tally cards -->
    <template v-else-if="slug === 'classic'">
      <article
        v-for="item in items"
        :key="item.key || item.label"
        class="bg-white border border-stone-300 rounded-md p-5 shadow-2xs flex flex-col justify-between hover:border-primary-700 transition-all duration-200"
      >
        <p class="text-xs font-serif italic text-primary-800 border-b border-stone-200 pb-2">
          {{ item.label }}
        </p>
        <p class="mt-4 text-3xl font-serif font-bold text-stone-900 tabular-nums">
          {{ item.value }}
        </p>
        <p v-if="item.caption && !compact" class="mt-2 text-xs font-sans text-stone-500">
          {{ item.caption }}
        </p>
      </article>
    </template>

    <!-- 6. LIGHT THEME: Soft translucent frosted bubbles -->
    <template v-else-if="slug === 'light-theme'">
      <article
        v-for="(item, idx) in items"
        :key="item.key || item.label"
        class="bg-white/90 backdrop-blur-md border border-slate-200/70 rounded-3xl p-6 shadow-xs hover:shadow-md hover:-translate-y-0.5 transition-all duration-200"
      >
        <div class="flex items-center justify-between gap-2">
          <p class="text-xs font-semibold text-slate-500">{{ item.label }}</p>
          <NuxtLink
            v-if="item.to"
            :to="item.to"
            class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold border border-slate-200 bg-white hover:bg-primary-500 hover:text-white hover:border-primary-500 transition"
            :aria-label="`Open ${item.label}`"
          >
            &#8599;
          </NuxtLink>
          <span
            v-else
            class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold"
            :class="
              idx % 3 === 1
                ? 'bg-emerald-50 text-emerald-600'
                : idx % 3 === 2
                  ? 'bg-sky-50 text-sky-600'
                  : 'bg-primary-50 text-primary-600'
            "
          >
            {{ idx + 1 }}
          </span>
        </div>
        <p
          class="mt-3 text-3xl font-semibold tracking-tight tabular-nums"
          :class="valueToneClass(item.accent, false)"
        >
          {{ item.value }}
        </p>
        <p v-if="item.caption && !compact" class="mt-2 text-xs text-slate-400">
          {{ item.caption }}
        </p>
      </article>
    </template>

    <!-- 7. MODERN THEME: Compact productivity monospace metric strip -->
    <template v-else-if="slug === 'modern'">
      <article
        v-for="item in items"
        :key="item.key || item.label"
        class="bg-white border border-zinc-200 rounded-2xl p-4 hover:border-zinc-900 transition-colors duration-150"
      >
        <div class="flex items-center justify-between gap-2">
          <span class="font-mono text-[11px] font-bold uppercase tracking-wider text-zinc-500">
            {{ item.label }}
          </span>
          <NuxtLink
            v-if="item.to"
            :to="item.to"
            class="w-6 h-6 rounded-full border border-zinc-200 flex items-center justify-center text-[11px] text-zinc-700 hover:bg-zinc-950 hover:text-white transition"
            :aria-label="`Open ${item.label}`"
          >
            &#8599;
          </NuxtLink>
          <span v-else class="w-1.5 h-1.5 rounded-full bg-primary-600" />
        </div>
        <div class="mt-2 flex items-baseline justify-between gap-2">
          <p class="text-2xl font-extrabold tracking-tight text-zinc-950 tabular-nums">
            {{ item.value }}
          </p>
        </div>
        <p v-if="item.caption && !compact" class="mt-1.5 text-[11px] text-zinc-500 truncate">
          {{ item.caption }}
        </p>
      </article>
    </template>

    <!-- 8. PROFESSIONAL THEME: Enterprise left-accented KPI panels -->
    <template v-else-if="slug === 'professional'">
      <article
        v-for="item in items"
        :key="item.key || item.label"
        class="bg-white border border-slate-200 border-l-4 border-l-primary-600 rounded-lg p-5 shadow-xs hover:shadow-md transition-all duration-200 flex flex-col justify-between"
      >
        <p class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">
          {{ item.label }}
        </p>
        <p
          class="mt-2 text-3xl font-bold tracking-tight tabular-nums"
          :class="valueToneClass(item.accent, false)"
        >
          {{ item.value }}
        </p>
        <p
          v-if="item.caption && !compact"
          class="mt-3 pt-2 border-t border-slate-100 text-xs text-slate-500"
        >
          {{ item.caption }}
        </p>
      </article>
    </template>

    <!-- 9. DEFAULT THEME: Minimal Modern Linear/Stripe flat cards -->
    <template v-else>
      <article
        v-for="item in items"
        :key="item.key || item.label"
        class="bg-white border border-slate-200/90 rounded-xl p-5 shadow-2xs hover:border-primary-300 hover:shadow-sm transition-all duration-150"
      >
        <div class="flex items-center justify-between gap-2">
          <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
            {{ item.label }}
          </p>
          <NuxtLink
            v-if="item.to"
            :to="item.to"
            class="w-7 h-7 rounded-lg bg-slate-50 border border-slate-200 text-slate-500 hover:text-primary-600 hover:border-primary-300 flex items-center justify-center text-xs font-bold transition"
            :aria-label="`Open ${item.label}`"
          >
            &#8599;
          </NuxtLink>
          <span v-else class="h-1.5 w-6 rounded-full bg-primary-500/80" />
        </div>
        <p
          class="mt-3 text-3xl font-extrabold tracking-tight tabular-nums"
          :class="valueToneClass(item.accent, false)"
        >
          {{ item.value }}
        </p>
        <p v-if="item.caption && !compact" class="mt-1.5 text-xs text-slate-500">
          {{ item.caption }}
        </p>
      </article>
    </template>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { normalizeThemeSlug } from '~/utils/themeTokens';

export interface StatItem {
  key?: string;
  label: string;
  value: string | number;
  caption?: string;
  to?: string;
  accent?: 'default' | 'primary' | 'success' | 'warning' | 'danger';
}

interface Props {
  items: StatItem[];
  columns?: '1' | '2' | '3' | '4';
  compact?: boolean;
  themeSlug?: string | null;
}

const props = withDefaults(defineProps<Props>(), {
  columns: '4',
  compact: false,
  themeSlug: null,
});

const { themeSlug: activeThemeSlug } = useThemeConfig();
const slug = computed(() => normalizeThemeSlug(props.themeSlug || activeThemeSlug.value));

const gridLayoutClass = computed(() => {
  if (props.columns === '1') return 'grid-cols-1';
  if (props.columns === '2') return 'grid-cols-1 sm:grid-cols-2';
  if (props.columns === '3') return 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3';
  return 'grid-cols-1 sm:grid-cols-2 xl:grid-cols-4';
});

const densityGapClass = computed(() => {
  if (slug.value === 'modern' || slug.value === 'corporate-theme') return 'gap-3.5';
  if (slug.value === 'light-theme' || slug.value === 'creative') return 'gap-6';
  return 'gap-5';
});

const dotAccentClass = (accent?: StatItem['accent']) => {
  if (accent === 'success') return 'bg-emerald-400 shadow-sm shadow-emerald-400/70';
  if (accent === 'warning') return 'bg-amber-400 shadow-sm shadow-amber-400/70';
  if (accent === 'danger') return 'bg-rose-400 shadow-sm shadow-rose-400/70';
  return 'bg-primary-400 shadow-sm shadow-primary-400/70';
};

const valueToneClass = (accent: StatItem['accent'] | undefined, dark: boolean) => {
  if (accent === 'primary') return dark ? 'text-primary-400' : 'text-primary-600';
  if (accent === 'success') return dark ? 'text-emerald-400' : 'text-emerald-600';
  if (accent === 'warning') return dark ? 'text-amber-300' : 'text-amber-600';
  if (accent === 'danger') return dark ? 'text-rose-400' : 'text-rose-600';
  return dark ? 'text-white' : 'text-slate-900';
};
</script>
