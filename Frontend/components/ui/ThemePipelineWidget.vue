<template>
  <section class="p-5 sm:p-6 space-y-4" :class="cardClass">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <span v-if="kicker" :class="profile.kickerClass">{{ kicker }}</span>
        <h2 class="text-base sm:text-lg mt-0.5" :class="profile.headingClass" :style="headingStyle">
          {{ title }}
        </h2>
        <p class="text-xs mt-0.5" :class="profile.mutedTextClass">
          {{ subtitle }}
        </p>
      </div>
      <NuxtLink
        v-if="viewAllTo"
        :to="viewAllTo"
        class="w-7 h-7 rounded-full border flex items-center justify-center text-xs transition shrink-0"
        :class="[profile.dividerClass, profile.bodyTextClass]"
        aria-label="Open pipeline"
      >
        &#8599;
      </NuxtLink>
    </div>

    <!-- Mode A: Creative / Prodify Collapsible Stage Accordion -->
    <div v-if="effectiveMode === 'accordion'" class="space-y-2.5">
      <div
        v-for="stage in normalizedStages"
        :key="stage.name"
        class="border rounded-2xl overflow-hidden transition"
        :class="profile.dividerClass"
      >
        <button
          type="button"
          class="w-full px-4 py-2.5 flex items-center justify-between gap-2 text-left text-xs cursor-pointer transition"
          :class="profile.subPanelClass"
          @click="toggleGroup(stage.name)"
        >
          <div class="flex items-center gap-2 min-w-0">
            <span
              class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider text-white shrink-0"
              :style="{ backgroundColor: stage.color || '#6366f1' }"
            >
              {{ stage.name }}
            </span>
            <span class="text-xs font-semibold truncate" :class="profile.mutedTextClass">
              {{ stage.count }} {{ stage.count === 1 ? 'candidate' : 'candidates' }}
            </span>
          </div>
          <span class="text-xs font-bold" :class="profile.mutedTextClass">
            {{ openGroups[stage.name] ? '−' : '+' }}
          </span>
        </button>

        <div
          v-if="openGroups[stage.name]"
          class="px-4 py-3 space-y-2 border-t text-xs"
          :class="[profile.dividerClass, profile.isDark ? 'bg-slate-950/60' : 'bg-white']"
        >
          <div
            v-if="appsForStage(stage.name).length === 0"
            class="text-[11px]"
            :class="profile.mutedTextClass"
          >
            No candidates currently in {{ stage.name }}.
          </div>
          <div
            v-for="app in appsForStage(stage.name)"
            :key="app.id"
            class="flex items-center justify-between gap-2 py-1"
          >
            <div class="min-w-0">
              <p class="font-semibold truncate" :class="profile.headingClass">
                {{ app.candidate_name }}
              </p>
              <p class="text-[11px] truncate" :class="profile.mutedTextClass">
                {{ app.job_title }}
              </p>
            </div>
            <ThemeStatusBadge :label="app.stage_name" tone="primary" />
          </div>
        </div>
      </div>
    </div>

    <!-- Mode B: Matrix Grid (Corporate / Bold) -->
    <div v-else-if="effectiveMode === 'matrix'" class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
      <div
        v-for="stage in normalizedStages"
        :key="stage.name"
        class="p-3 space-y-1.5"
        :class="profile.subPanelClass"
      >
        <div class="flex items-center justify-between gap-1">
          <span
            class="w-2.5 h-2.5 rounded-full shrink-0"
            :style="{ backgroundColor: stage.color || '#4f46e5' }"
          />
          <span
            class="text-[10px] font-bold uppercase tabular-nums"
            :class="profile.mutedTextClass"
          >
            {{ stage.percentage }}%
          </span>
        </div>
        <p class="text-xl font-extrabold tabular-nums leading-none" :class="profile.headingClass">
          {{ stage.count }}
        </p>
        <p class="text-[11px] font-semibold truncate" :class="profile.bodyTextClass">
          {{ stage.name }}
        </p>
      </div>
    </div>

    <!-- Mode C: Horizontal Stage Funnel Bars + Recent Candidate Activity -->
    <div v-else class="space-y-4">
      <div class="space-y-2.5">
        <div v-for="stage in normalizedStages" :key="stage.name" class="space-y-1">
          <div class="flex items-center justify-between text-xs gap-2">
            <span class="font-semibold truncate" :class="profile.bodyTextClass">
              {{ stage.name }}
            </span>
            <span class="font-bold tabular-nums shrink-0" :class="profile.headingClass">
              {{ stage.count }} &bull; {{ stage.percentage }}%
            </span>
          </div>
          <div
            class="h-2 w-full rounded-full overflow-hidden"
            :class="profile.isDark ? 'bg-slate-800' : 'bg-slate-100'"
          >
            <div
              class="h-full rounded-full transition-all duration-300"
              :style="{
                width: `${Math.max(stage.count > 0 ? 6 : 0, Math.min(100, stage.percentage))}%`,
                backgroundColor: stage.color || '#4f46e5',
              }"
            />
          </div>
        </div>
      </div>

      <div
        v-if="applications.length > 0"
        class="pt-3 border-t space-y-2"
        :class="profile.dividerClass"
      >
        <p class="text-[11px] font-bold uppercase tracking-wider" :class="profile.mutedTextClass">
          Latest Stage Activity
        </p>
        <div
          v-for="app in applications.slice(0, 3)"
          :key="app.id"
          class="flex items-center justify-between gap-2 text-xs"
        >
          <div class="min-w-0">
            <p class="font-semibold truncate" :class="profile.headingClass">
              {{ app.candidate_name }}
            </p>
            <p class="text-[11px] truncate" :class="profile.mutedTextClass">
              {{ app.job_title }}
            </p>
          </div>
          <ThemeStatusBadge :label="app.stage_name" tone="primary" dot />
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed, reactive } from 'vue';
import ThemeStatusBadge from '~/components/ui/ThemeStatusBadge.vue';

export interface PipelineStageItem {
  id?: number | string;
  slug?: string;
  name: string;
  color?: string;
  count: number;
  percentage: number;
}

export interface PipelineApplicationItem {
  id: number;
  candidate_name: string;
  job_title: string;
  stage_name: string;
  stage_color?: string;
  applied_at?: string | null;
}

interface Props {
  title?: string;
  subtitle?: string;
  kicker?: string;
  stages: PipelineStageItem[];
  applications?: PipelineApplicationItem[];
  viewAllTo?: string;
  mode?: 'auto' | 'accordion' | 'matrix' | 'funnel';
  themeSlug?: string;
}

const props = withDefaults(defineProps<Props>(), {
  title: 'Hiring Pipeline Funnel',
  subtitle: 'Stage conversion across active candidates',
  kicker: '',
  applications: () => [],
  viewAllTo: '/employer/candidates',
  mode: 'auto',
  themeSlug: undefined,
});

const {
  themeSlug: activeSlug,
  profile,
  cardClass,
  headingStyle,
} = useResolvedSectionTheme('employer-dashboard');

const slug = computed(() => props.themeSlug || activeSlug.value);

const effectiveMode = computed(() => {
  if (props.mode !== 'auto') return props.mode;
  if (slug.value === 'creative') return 'accordion';
  if (slug.value === 'corporate-theme' || slug.value === 'bold') return 'matrix';
  return 'funnel';
});

const normalizedStages = computed<PipelineStageItem[]>(() => {
  if (props.stages && props.stages.length > 0) return props.stages;
  return [
    { name: 'Applied', color: '#6366f1', count: 0, percentage: 0 },
    { name: 'Shortlisted', color: '#0ea5e9', count: 0, percentage: 0 },
    { name: 'Interview Scheduled', color: '#8b5cf6', count: 0, percentage: 0 },
    { name: 'Selected', color: '#10b981', count: 0, percentage: 0 },
  ];
});

const openGroups = reactive<Record<string, boolean>>({
  Applied: true,
  Shortlisted: true,
  'Interview Scheduled': true,
});

const toggleGroup = (name: string) => {
  openGroups[name] = !openGroups[name];
};

const appsForStage = (stageName: string) =>
  props.applications.filter((a) => (a.stage_name || '').toLowerCase() === stageName.toLowerCase());
</script>
