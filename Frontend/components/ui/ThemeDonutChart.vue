<template>
  <section class="p-5 sm:p-6 space-y-4" :class="cardClass">
    <div class="flex items-start justify-between gap-2">
      <div>
        <span v-if="kicker" :class="profile.kickerClass">{{ kicker }}</span>
        <h2 class="text-base sm:text-lg mt-0.5" :class="profile.headingClass" :style="headingStyle">
          {{ title }}
        </h2>
        <p class="text-xs mt-0.5" :class="profile.mutedTextClass">
          {{ subtitle }}
        </p>
      </div>
      <span class="px-2.5 py-0.5 text-[11px] font-bold tabular-nums" :class="profile.badgeClass">
        {{ totalCount }} {{ unitLabel }}
      </span>
    </div>

    <!-- Layout A: SVG Ring + Interactive Legend -->
    <div
      v-if="variant === 'ring'"
      class="grid grid-cols-1 sm:grid-cols-[148px_1fr] gap-5 items-center"
    >
      <div class="relative mx-auto w-36 h-36 flex items-center justify-center">
        <svg viewBox="0 0 120 120" class="w-full h-full -rotate-90" role="img" :aria-label="title">
          <circle
            cx="60"
            cy="60"
            r="44"
            fill="none"
            :stroke="profile.isDark ? '#1e293b' : '#e2e8f0'"
            stroke-width="14"
          />
          <circle
            v-for="arc in ringArcs"
            :key="arc.key"
            cx="60"
            cy="60"
            r="44"
            fill="none"
            :stroke="arc.color"
            :stroke-width="hoveredKey === arc.key ? 17 : 14"
            :stroke-dasharray="`${arc.dash} ${circumference}`"
            :stroke-dashoffset="-arc.offset"
            stroke-linecap="butt"
            class="transition-all duration-200 cursor-pointer"
            @mouseenter="hoveredKey = arc.key"
            @mouseleave="hoveredKey = null"
          />
        </svg>
        <div class="absolute inset-0 flex flex-col items-center justify-center text-center px-3">
          <span class="text-xl font-extrabold tabular-nums" :class="profile.headingClass">
            {{ focusedSegment ? focusedSegment.count : (centerValue ?? totalCount) }}
          </span>
          <span
            class="text-[10px] font-semibold uppercase tracking-wider truncate max-w-[84px]"
            :class="profile.mutedTextClass"
          >
            {{ focusedSegment ? focusedSegment.label : centerLabel }}
          </span>
        </div>
      </div>

      <div class="space-y-2.5">
        <div
          v-for="(seg, idx) in normalizedSegments"
          :key="seg.key"
          class="flex items-center justify-between gap-2 text-xs px-2.5 py-1.5 transition cursor-pointer"
          :class="[profile.subPanelClass, hoveredKey === seg.key ? 'ring-1 ring-primary-500' : '']"
          @mouseenter="hoveredKey = seg.key"
          @mouseleave="hoveredKey = null"
        >
          <div class="flex items-center gap-2 min-w-0">
            <span
              class="w-2.5 h-2.5 rounded-full shrink-0"
              :style="{ backgroundColor: segmentColor(seg, idx) }"
            />
            <span class="font-semibold truncate" :class="profile.headingClass">
              {{ seg.label }}
            </span>
          </div>
          <span class="font-bold tabular-nums shrink-0" :class="profile.bodyTextClass">
            {{ seg.count }} ({{ seg.percentage }}%)
          </span>
        </div>
      </div>
    </div>

    <!-- Layout B: Clean Horizontal Progress Breakdown (HirePrice Insight Style) -->
    <div v-else class="space-y-3">
      <div v-for="(seg, idx) in normalizedSegments" :key="seg.key" class="space-y-1.5">
        <div class="flex items-center justify-between text-xs gap-2">
          <div class="flex items-center gap-2 min-w-0">
            <span
              class="w-2.5 h-2.5 rounded-full shrink-0"
              :style="{ backgroundColor: segmentColor(seg, idx) }"
            />
            <span class="font-semibold truncate" :class="profile.bodyTextClass">
              {{ seg.label }}
            </span>
          </div>
          <span class="font-bold tabular-nums shrink-0" :class="profile.headingClass">
            {{ seg.count }} &bull; {{ seg.percentage }}%
          </span>
        </div>
        <div
          class="h-2.5 w-full overflow-hidden"
          :class="[
            slug === 'bold' ? 'rounded-none border border-slate-950' : 'rounded-full',
            profile.isDark ? 'bg-slate-800' : 'bg-slate-100',
          ]"
        >
          <div
            class="h-full transition-all duration-300"
            :class="slug === 'bold' ? 'rounded-none' : 'rounded-full'"
            :style="{
              width: `${Math.max(seg.count > 0 ? 6 : 0, Math.min(100, seg.percentage))}%`,
              backgroundColor: segmentColor(seg, idx),
            }"
          />
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';

export interface DistributionSegment {
  key: string;
  label: string;
  count: number;
  percentage: number;
  color?: string;
}

interface Props {
  title: string;
  subtitle?: string;
  kicker?: string;
  unitLabel?: string;
  centerLabel?: string;
  centerValue?: string | number;
  segments: DistributionSegment[];
  variant?: 'ring' | 'bars';
  themeSlug?: string;
}

const props = withDefaults(defineProps<Props>(), {
  subtitle: 'Distribution across active openings',
  kicker: '',
  unitLabel: 'total',
  centerLabel: 'Total',
  centerValue: undefined,
  variant: 'ring',
  themeSlug: undefined,
});

const {
  themeSlug: activeSlug,
  profile,
  cardClass,
  headingStyle,
} = useResolvedSectionTheme('employer-dashboard');

const slug = computed(() => props.themeSlug || activeSlug.value);
const hoveredKey = ref<string | null>(null);

const paletteColors = [
  'rgb(var(--color-primary-600))',
  'rgb(var(--color-secondary-500))',
  '#10b981',
  '#f59e0b',
  '#6366f1',
];

const segmentColor = (seg: DistributionSegment, idx: number) =>
  seg.color || paletteColors[idx % paletteColors.length];

const normalizedSegments = computed<DistributionSegment[]>(() => {
  if (props.segments && props.segments.length > 0) return props.segments;
  return [
    { key: 'office', label: 'On-Site', count: 0, percentage: 0 },
    { key: 'hybrid', label: 'Hybrid', count: 0, percentage: 0 },
    { key: 'remote', label: 'Remote', count: 0, percentage: 0 },
  ];
});

const totalCount = computed(() =>
  normalizedSegments.value.reduce((acc, s) => acc + Number(s.count || 0), 0),
);

const focusedSegment = computed(
  () => normalizedSegments.value.find((s) => s.key === hoveredKey.value) || null,
);

const radius = 44;
const circumference = 2 * Math.PI * radius;

const ringArcs = computed(() => {
  const total = totalCount.value;
  if (total <= 0) return [];
  let accumulated = 0;
  return normalizedSegments.value
    .filter((s) => Number(s.count) > 0)
    .map((seg, idx) => {
      const fraction = Number(seg.count) / total;
      const dash = fraction * circumference;
      const arc = {
        key: seg.key,
        dash: Math.max(4, dash - 2),
        offset: accumulated,
        color: segmentColor(seg, idx),
      };
      accumulated += dash;
      return arc;
    });
});
</script>
