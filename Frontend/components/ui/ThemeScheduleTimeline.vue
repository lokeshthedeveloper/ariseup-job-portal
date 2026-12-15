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
        v-if="ctaTo"
        :to="ctaTo"
        class="px-3 py-1 text-xs font-semibold transition"
        :class="profile.outlineBtnClass"
      >
        {{ ctaLabel }}
      </NuxtLink>
    </div>

    <!-- Week Calendar Pill Strip (Pillio / Prodify Schedule Accent) -->
    <div v-if="effectiveMode === 'calendar-strip'" class="space-y-3">
      <div class="grid grid-cols-7 gap-1.5 text-center">
        <div
          v-for="day in weekDays"
          :key="day.dayNum"
          class="py-2 rounded-2xl border transition text-xs"
          :class="
            day.isToday
              ? 'border-primary-500 bg-primary-600 text-white shadow-xs font-bold'
              : [profile.dividerClass, profile.subPanelClass]
          "
        >
          <span class="block text-[10px] opacity-75">{{ day.short }}</span>
          <span class="block text-sm font-extrabold tabular-nums mt-0.5">{{ day.dayNum }}</span>
        </div>
      </div>

      <div
        v-if="interviews.length === 0"
        class="p-4 text-center space-y-1"
        :class="profile.subPanelClass"
      >
        <p class="text-xs font-semibold" :class="profile.headingClass">No interviews scheduled</p>
        <p class="text-[11px]" :class="profile.mutedTextClass">
          Schedule candidate interviews inside ATS or monitor upcoming invitations here.
        </p>
      </div>

      <div v-else class="space-y-2">
        <div
          v-for="iv in interviews"
          :key="iv.id"
          class="p-3.5 flex items-center justify-between gap-3"
          :class="profile.subPanelClass"
        >
          <div class="min-w-0">
            <p class="text-xs font-bold truncate" :class="profile.headingClass">
              {{ iv.candidate_name || iv.company_name || 'Interview Session' }}
            </p>
            <p class="text-[11px] truncate" :class="profile.mutedTextClass">
              {{ iv.job_title }} &bull; {{ formatSlot(iv.scheduled_at) }}
            </p>
          </div>
          <ThemeStatusBadge :label="iv.status" tone="primary" />
        </div>
      </div>
    </div>

    <!-- Horizontal Milestone Track (Pillio Bottom Timeline Strip) -->
    <div v-else-if="effectiveMode === 'horizontal-track'" class="space-y-3">
      <div class="relative pt-2 overflow-x-auto">
        <div
          v-if="timelineNodes.length === 0"
          class="p-4 text-center text-xs"
          :class="[profile.subPanelClass, profile.mutedTextClass]"
        >
          Recent job launches and interview milestones will chart across this timeline
          automatically.
        </div>
        <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
          <div
            v-for="node in timelineNodes"
            :key="node.key"
            class="p-3.5 space-y-1.5 border-t-2 transition"
            :class="[profile.subPanelClass, 'border-t-primary-500']"
          >
            <div class="flex items-center justify-between gap-2 text-[10px]">
              <span class="font-bold uppercase tracking-wider" :class="profile.mutedTextClass">
                {{ node.time }}
              </span>
              <ThemeStatusBadge :label="node.badge" tone="success" />
            </div>
            <p class="text-xs font-bold truncate" :class="profile.headingClass">
              {{ node.title }}
            </p>
            <p class="text-[11px] truncate" :class="profile.mutedTextClass">
              {{ node.meta }}
            </p>
          </div>
        </div>
      </div>
    </div>

    <!-- Default Clean Compact Schedule Feed -->
    <div v-else class="space-y-2.5">
      <div
        v-if="interviews.length === 0"
        class="p-4 text-center text-xs space-y-1"
        :class="profile.subPanelClass"
      >
        <p class="font-semibold" :class="profile.headingClass">No upcoming interviews queued</p>
        <p class="text-[11px]" :class="profile.mutedTextClass">
          When interviews are scheduled, times and formats appear here live.
        </p>
      </div>

      <div
        v-for="iv in interviews"
        :key="iv.id"
        class="p-3 flex items-center justify-between gap-3"
        :class="profile.subPanelClass"
      >
        <div class="min-w-0">
          <p class="text-xs font-bold truncate" :class="profile.headingClass">
            {{ iv.candidate_name || iv.company_name || 'Session' }}
          </p>
          <p class="text-[11px] truncate" :class="profile.mutedTextClass">
            {{ iv.job_title }} &bull; {{ iv.interview_type.replace(/_/g, ' ') }} &bull;
            {{ formatSlot(iv.scheduled_at) }}
          </p>
        </div>
        <ThemeStatusBadge :label="iv.status" tone="primary" dot />
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import ThemeStatusBadge from '~/components/ui/ThemeStatusBadge.vue';

export interface InterviewScheduleItem {
  id: number;
  interview_type: string;
  scheduled_at?: string | null;
  duration_minutes?: number | null;
  status: string;
  candidate_name?: string;
  company_name?: string;
  job_title?: string;
}

interface Props {
  title?: string;
  subtitle?: string;
  kicker?: string;
  interviews: InterviewScheduleItem[];
  recentJobs?: Array<Record<string, any>>;
  ctaTo?: string;
  ctaLabel?: string;
  mode?: 'auto' | 'calendar-strip' | 'horizontal-track' | 'feed';
  themeSlug?: string;
}

const props = withDefaults(defineProps<Props>(), {
  title: 'Upcoming Interviews & Schedule',
  subtitle: 'Live interview slots & workspace milestones',
  kicker: '',
  recentJobs: () => [],
  ctaTo: '/employer/candidates',
  ctaLabel: 'Manage',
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
  if (slug.value === 'light-theme' || slug.value === 'creative') return 'calendar-strip';
  return 'feed';
});

const weekDays = computed(() => {
  const now = new Date();
  const baseDay = now.getDay();
  const mondayOffset = baseDay === 0 ? -6 : 1 - baseDay;
  return Array.from({ length: 7 }, (_, i) => {
    const d = new Date(now);
    d.setDate(now.getDate() + mondayOffset + i);
    return {
      short: d.toLocaleDateString('en-US', { weekday: 'short' }),
      dayNum: d.getDate(),
      isToday: d.toDateString() === now.toDateString(),
    };
  });
});

const formatSlot = (iso?: string | null) => {
  if (!iso) return 'TBD';
  const dt = new Date(iso);
  if (Number.isNaN(dt.getTime())) return 'Scheduled';
  return dt.toLocaleString('en-US', {
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
};

const timelineNodes = computed(() => {
  const ivNodes = (props.interviews || []).map((iv) => ({
    key: `iv-${iv.id}`,
    title: iv.candidate_name || iv.job_title || 'Interview',
    meta: `${iv.interview_type.replace(/_/g, ' ')} • ${iv.job_title || ''}`,
    time: formatSlot(iv.scheduled_at),
    badge: iv.status || 'scheduled',
  }));
  if (ivNodes.length >= 4) return ivNodes.slice(0, 4);

  const jobNodes = (props.recentJobs || []).map((j: any) => ({
    key: `job-${j.id}`,
    title: j.title || 'Job Opening',
    meta: `${String(j.work_mode || 'office').toUpperCase()} • ${j.views_count || 0} views`,
    time: formatSlot(j.created_at),
    badge: j.status || 'active',
  }));
  return [...ivNodes, ...jobNodes].slice(0, 4);
});
</script>
