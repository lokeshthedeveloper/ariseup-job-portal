<template>
  <section class="p-5 sm:p-6 space-y-4" :class="cardClass">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div class="min-w-0">
        <span v-if="kicker" :class="profile.kickerClass">{{ kicker }}</span>
        <h2 class="text-base sm:text-lg mt-0.5" :class="profile.headingClass" :style="headingStyle">
          {{ title }}
        </h2>
        <p class="text-xs mt-0.5" :class="profile.mutedTextClass">
          {{ subtitle }}
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2 shrink-0">
        <button
          type="button"
          class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-bold transition cursor-pointer"
          :class="[
            slug === 'bold'
              ? 'border-2 border-slate-950 rounded-none'
              : 'rounded-full border ' + profile.dividerClass,
            showPrimary
              ? profile.isDark
                ? 'bg-slate-800 text-white'
                : 'bg-primary-50 text-primary-700'
              : 'opacity-45 ' + profile.mutedTextClass,
          ]"
          @click="showPrimary = !showPrimary"
        >
          <span class="w-2 h-2 rounded-full bg-primary-600" />
          <span>{{ primaryLabel }}</span>
          <strong class="tabular-nums">{{ totalPrimary }}</strong>
        </button>

        <button
          type="button"
          class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-bold transition cursor-pointer"
          :class="[
            slug === 'bold'
              ? 'border-2 border-slate-950 rounded-none'
              : 'rounded-full border ' + profile.dividerClass,
            showSecondary
              ? profile.isDark
                ? 'bg-slate-800 text-white'
                : 'bg-secondary-50 text-secondary-700'
              : 'opacity-45 ' + profile.mutedTextClass,
          ]"
          @click="showSecondary = !showSecondary"
        >
          <span class="w-2 h-2 rounded-full bg-secondary-500" />
          <span>{{ secondaryLabel }}</span>
          <strong class="tabular-nums">{{ totalSecondary }}</strong>
        </button>
      </div>
    </div>

    <!-- Active Point Inspection Readout -->
    <div
      class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2 text-xs"
      :class="profile.subPanelClass"
    >
      <div class="flex items-center gap-2">
        <span class="font-bold" :class="profile.headingClass">
          {{ activePoint?.label || '7-Day Window' }}
        </span>
        <span v-if="activePoint?.date" class="text-[11px]" :class="profile.mutedTextClass">
          ({{ activePoint.date }})
        </span>
      </div>
      <div class="flex items-center gap-4 tabular-nums font-semibold">
        <span :class="profile.bodyTextClass">
          {{ primaryLabel }}: <strong>{{ activePoint?.primary ?? totalPrimary }}</strong>
        </span>
        <span :class="profile.bodyTextClass">
          {{ secondaryLabel }}: <strong>{{ activePoint?.secondary ?? totalSecondary }}</strong>
        </span>
      </div>
    </div>

    <!-- Mode A: Pillio Striped Column Bars (light-theme default) -->
    <div v-if="effectiveMode === 'striped-columns'" class="pt-2">
      <div class="grid grid-cols-7 gap-2.5 items-end h-44">
        <button
          v-for="(pt, idx) in normalizedSeries"
          :key="pt.label + idx"
          type="button"
          class="group flex flex-col items-center gap-2 h-full justify-end cursor-pointer focus:outline-none"
          @mouseenter="activeIdx = idx"
          @focus="activeIdx = idx"
        >
          <span
            class="text-[10px] font-bold tabular-nums transition"
            :class="activeIdx === idx ? 'text-primary-600' : profile.mutedTextClass"
          >
            {{ pointCombined(pt) }}
          </span>
          <div
            class="w-full max-w-[34px] h-28 rounded-2xl overflow-hidden flex flex-col justify-end p-0.5 transition-all"
            :class="
              activeIdx === idx
                ? 'bg-primary-100/90 ring-2 ring-primary-400'
                : 'bg-slate-100/90 group-hover:bg-primary-50'
            "
          >
            <div
              class="w-full rounded-xl transition-all duration-300"
              :class="
                pointCombined(pt) > 0
                  ? 'bg-gradient-to-t from-primary-600 to-secondary-400'
                  : 'bg-slate-300/60'
              "
              :style="{ height: `${barHeightPercent(pt)}%` }"
            />
          </div>
          <span
            class="text-[11px] font-semibold"
            :class="activeIdx === idx ? profile.headingClass : profile.mutedTextClass"
          >
            {{ pt.label }}
          </span>
        </button>
      </div>
    </div>

    <!-- Mode B: Brutalist Block Bars (bold default) -->
    <div v-else-if="effectiveMode === 'brutalist-bars'" class="pt-2">
      <div class="grid grid-cols-7 gap-2 items-end h-44 border-b-4 border-slate-950 pb-2">
        <button
          v-for="(pt, idx) in normalizedSeries"
          :key="pt.label + idx"
          type="button"
          class="flex flex-col items-center gap-1.5 h-full justify-end cursor-pointer focus:outline-none"
          @mouseenter="activeIdx = idx"
          @focus="activeIdx = idx"
        >
          <span class="text-[10px] font-black tabular-nums text-slate-950">
            {{ pointCombined(pt) }}
          </span>
          <div class="w-full flex items-end justify-center gap-1 h-28">
            <div
              v-if="showPrimary"
              class="w-1/2 border-2 border-slate-950 bg-primary-600 transition-all duration-200"
              :style="{ height: `${Math.max(12, Math.round((pt.primary / maxVal) * 100))}%` }"
            />
            <div
              v-if="showSecondary"
              class="w-1/2 border-2 border-slate-950 bg-amber-300 transition-all duration-200"
              :style="{ height: `${Math.max(12, Math.round((pt.secondary / maxVal) * 100))}%` }"
            />
          </div>
          <span class="text-[10px] font-black uppercase tracking-wider text-slate-950">
            {{ pt.label }}
          </span>
        </button>
      </div>
    </div>

    <!-- Mode C: Interactive Dual-Spline SVG Trend Chart (hireprice / dark-theme / classic / default) -->
    <div v-else class="relative">
      <svg
        viewBox="0 0 560 190"
        class="w-full h-48 overflow-visible select-none"
        role="img"
        :aria-label="title"
      >
        <defs>
          <linearGradient :id="`grad-pri-${uid}`" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="rgb(var(--color-primary-500))" stop-opacity="0.34" />
            <stop offset="100%" stop-color="rgb(var(--color-primary-500))" stop-opacity="0.02" />
          </linearGradient>
          <linearGradient :id="`grad-sec-${uid}`" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="rgb(var(--color-secondary-500))" stop-opacity="0.22" />
            <stop offset="100%" stop-color="rgb(var(--color-secondary-500))" stop-opacity="0.01" />
          </linearGradient>
        </defs>

        <!-- Horizontal Reference Gridlines -->
        <g v-for="tick in gridTicks" :key="tick.y">
          <line
            x1="34"
            :y1="tick.y"
            x2="544"
            :y2="tick.y"
            :stroke="profile.isDark ? '#1e293b' : '#e2e8f0'"
            stroke-dasharray="4 4"
            stroke-width="1"
          />
          <text
            x="24"
            :y="tick.y + 4"
            text-anchor="end"
            font-size="10"
            :fill="profile.isDark ? '#64748b' : '#94a3b8'"
          >
            {{ tick.label }}
          </text>
        </g>

        <!-- Area Fill & Curve for Secondary Metric -->
        <path
          v-if="showSecondary && effectiveMode !== 'editorial-line'"
          :d="secondaryAreaPath"
          :fill="`url(#grad-sec-${uid})`"
        />
        <path
          v-if="showSecondary"
          :d="secondaryLinePath"
          fill="none"
          stroke="rgb(var(--color-secondary-500))"
          :stroke-width="effectiveMode === 'editorial-line' ? 2 : 2.5"
          :stroke-dasharray="effectiveMode === 'editorial-line' ? '5 4' : undefined"
          stroke-linecap="round"
        />

        <!-- Area Fill & Curve for Primary Metric -->
        <path
          v-if="showPrimary && effectiveMode !== 'editorial-line'"
          :d="primaryAreaPath"
          :fill="`url(#grad-pri-${uid})`"
        />
        <path
          v-if="showPrimary"
          :d="primaryLinePath"
          fill="none"
          stroke="rgb(var(--color-primary-600))"
          stroke-width="3"
          stroke-linecap="round"
        />

        <!-- Active Vertical Guide -->
        <line
          v-if="activeCoords"
          :x1="activeCoords.x"
          y1="14"
          :x2="activeCoords.x"
          y2="154"
          :stroke="profile.isDark ? '#475569' : '#94a3b8'"
          stroke-dasharray="3 3"
          stroke-width="1.2"
        />

        <!-- Interactive Data Nodes + Hit Areas -->
        <g v-for="(coord, idx) in coords" :key="coord.label + idx">
          <circle
            v-if="showSecondary"
            :cx="coord.x"
            :cy="coord.ySecondary"
            :r="activeIdx === idx ? 5 : 3"
            fill="rgb(var(--color-secondary-500))"
            :stroke="profile.isDark ? '#0f172a' : '#ffffff'"
            stroke-width="2"
          />
          <circle
            v-if="showPrimary"
            :cx="coord.x"
            :cy="coord.yPrimary"
            :r="activeIdx === idx ? 5.5 : 3.5"
            fill="rgb(var(--color-primary-600))"
            :stroke="profile.isDark ? '#0f172a' : '#ffffff'"
            stroke-width="2"
          />
          <text
            :x="coord.x"
            y="176"
            text-anchor="middle"
            font-size="11"
            :font-weight="activeIdx === idx ? '700' : '500'"
            :fill="
              activeIdx === idx
                ? 'rgb(var(--color-primary-600))'
                : profile.isDark
                  ? '#94a3b8'
                  : '#64748b'
            "
          >
            {{ coord.label }}
          </text>
          <rect
            :x="coord.x - 32"
            y="10"
            width="64"
            height="168"
            fill="transparent"
            class="cursor-pointer"
            @mouseenter="activeIdx = idx"
            @click="activeIdx = idx"
          />
        </g>
      </svg>
    </div>

    <p v-if="totalPrimary === 0 && totalSecondary === 0" class="text-[11px] text-center opacity-75">
      Showing empty 7-day baseline — counts will populate live as new postings and applications
      arrive.
    </p>
  </section>
</template>

<script setup lang="ts">
import { computed, ref, useId } from 'vue';

export interface TrendPoint {
  label: string;
  date?: string;
  primary: number;
  secondary: number;
}

interface Props {
  title: string;
  subtitle?: string;
  kicker?: string;
  primaryLabel?: string;
  secondaryLabel?: string;
  series: TrendPoint[];
  mode?: 'auto' | 'smooth-area' | 'striped-columns' | 'brutalist-bars' | 'editorial-line';
  themeSlug?: string;
}

const props = withDefaults(defineProps<Props>(), {
  subtitle: '7-day real portal activity trend',
  kicker: '',
  primaryLabel: 'Jobs',
  secondaryLabel: 'Applications',
  mode: 'auto',
  themeSlug: undefined,
});

const uid = useId();
const {
  themeSlug: activeSlug,
  profile,
  cardClass,
  headingStyle,
} = useResolvedSectionTheme('employer-dashboard');

const slug = computed(() => props.themeSlug || activeSlug.value);
const showPrimary = ref(true);
const showSecondary = ref(true);

const effectiveMode = computed(() => {
  if (props.mode !== 'auto') return props.mode;
  if (slug.value === 'light-theme') return 'striped-columns';
  if (slug.value === 'bold') return 'brutalist-bars';
  if (slug.value === 'classic') return 'editorial-line';
  return 'smooth-area';
});

const normalizedSeries = computed<TrendPoint[]>(() => {
  if (props.series && props.series.length > 0) return props.series;
  return ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'].map((label) => ({
    label,
    primary: 0,
    secondary: 0,
  }));
});

const activeIdx = ref(Math.max(0, normalizedSeries.value.length - 1));
const activePoint = computed(() => normalizedSeries.value[activeIdx.value] || null);

const totalPrimary = computed(() =>
  normalizedSeries.value.reduce((acc, p) => acc + Number(p.primary || 0), 0),
);
const totalSecondary = computed(() =>
  normalizedSeries.value.reduce((acc, p) => acc + Number(p.secondary || 0), 0),
);

const maxVal = computed(() => {
  let highest = 1;
  for (const pt of normalizedSeries.value) {
    if (showPrimary.value && pt.primary > highest) highest = pt.primary;
    if (showSecondary.value && pt.secondary > highest) highest = pt.secondary;
  }
  return highest;
});

const pointCombined = (pt: TrendPoint) =>
  (showPrimary.value ? Number(pt.primary || 0) : 0) +
  (showSecondary.value ? Number(pt.secondary || 0) : 0);

const barHeightPercent = (pt: TrendPoint) => {
  const combined = pointCombined(pt);
  const peak = Math.max(1, ...normalizedSeries.value.map((item) => pointCombined(item)));
  if (combined <= 0) return 14;
  return Math.max(20, Math.round((combined / peak) * 100));
};

const gridTicks = computed(() => {
  const top = maxVal.value;
  const mid = Math.round(top / 2);
  return [
    { y: 20, label: top },
    { y: 86, label: mid },
    { y: 152, label: 0 },
  ];
});

const coords = computed(() => {
  const items = normalizedSeries.value;
  const count = Math.max(2, items.length);
  const startX = 48;
  const endX = 532;
  const stepX = (endX - startX) / (count - 1);
  const topY = 20;
  const baseY = 152;
  const spanY = baseY - topY;

  return items.map((item, idx) => ({
    label: item.label,
    x: Math.round(startX + idx * stepX),
    yPrimary: Math.round(baseY - (Number(item.primary || 0) / maxVal.value) * spanY),
    ySecondary: Math.round(baseY - (Number(item.secondary || 0) / maxVal.value) * spanY),
  }));
});

const activeCoords = computed(() => coords.value[activeIdx.value] || null);

const buildCurvePath = (points: Array<{ x: number; y: number }>, editorial: boolean) => {
  if (points.length === 0) return '';
  if (points.length === 1) return `M ${points[0].x} ${points[0].y}`;
  if (editorial) {
    return points.map((p, i) => `${i === 0 ? 'M' : 'L'} ${p.x} ${p.y}`).join(' ');
  }
  let d = `M ${points[0].x} ${points[0].y}`;
  for (let i = 0; i < points.length - 1; i++) {
    const p0 = points[i];
    const p1 = points[i + 1];
    const cx = Math.round((p0.x + p1.x) / 2);
    d += ` C ${cx} ${p0.y}, ${cx} ${p1.y}, ${p1.x} ${p1.y}`;
  }
  return d;
};

const primaryLinePath = computed(() =>
  buildCurvePath(
    coords.value.map((c) => ({ x: c.x, y: c.yPrimary })),
    effectiveMode.value === 'editorial-line',
  ),
);

const secondaryLinePath = computed(() =>
  buildCurvePath(
    coords.value.map((c) => ({ x: c.x, y: c.ySecondary })),
    effectiveMode.value === 'editorial-line',
  ),
);

const primaryAreaPath = computed(() => {
  const pts = coords.value;
  if (pts.length === 0) return '';
  return `${primaryLinePath.value} L ${pts[pts.length - 1].x} 152 L ${pts[0].x} 152 Z`;
});

const secondaryAreaPath = computed(() => {
  const pts = coords.value;
  if (pts.length === 0) return '';
  return `${secondaryLinePath.value} L ${pts[pts.length - 1].x} 152 L ${pts[0].x} 152 Z`;
});
</script>
