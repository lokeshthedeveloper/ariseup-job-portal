<template>
  <section
    v-if="mode === 'pulse'"
    class="p-6 space-y-4"
    :class="cardClass"
    :style="cardSurfaceStyle"
  >
    <!-- Mode 1: Hiring Workspace Pulse & Completion -->
    <div class="flex items-center justify-between gap-2">
      <div>
        <h2 class="text-base" :class="profile.headingClass">Hiring Workspace Pulse</h2>
        <p class="text-xs" :class="profile.mutedTextClass">
          Real portal completion &amp; posting mix
        </p>
      </div>
      <NuxtLink
        to="/employer/profile"
        class="w-7 h-7 rounded-full border flex items-center justify-center text-xs transition shrink-0"
        :class="[profile.dividerClass, profile.bodyTextClass]"
        aria-label="Manage profile"
      >
        &#8599;
      </NuxtLink>
    </div>

    <div class="space-y-3 pt-1">
      <div class="space-y-1.5">
        <div class="flex items-center justify-between text-xs">
          <span class="font-semibold" :class="profile.bodyTextClass">
            Company Profile Completion
          </span>
          <span class="font-bold tabular-nums" :class="profile.headingClass">
            {{ profileCompletion }}%
          </span>
        </div>
        <div
          class="h-2 w-full rounded-full overflow-hidden"
          :class="profile.isDark ? 'bg-slate-800' : 'bg-slate-100'"
        >
          <div
            class="h-full rounded-full bg-primary-500 transition-all duration-300"
            :style="{ width: `${Math.min(100, profileCompletion)}%` }"
          />
        </div>
      </div>

      <div class="space-y-1.5">
        <div class="flex items-center justify-between text-xs">
          <span class="font-semibold" :class="profile.bodyTextClass">Active Job Share</span>
          <span class="font-bold tabular-nums" :class="profile.headingClass">
            {{ activeRatio }}%
          </span>
        </div>
        <div
          class="h-2 w-full rounded-full overflow-hidden"
          :class="profile.isDark ? 'bg-slate-800' : 'bg-slate-100'"
        >
          <div
            class="h-full rounded-full bg-emerald-500 transition-all duration-300"
            :style="{ width: `${activeRatio}%` }"
          />
        </div>
      </div>
    </div>

    <div class="grid grid-cols-2 gap-2.5 pt-2 border-t" :class="profile.dividerClass">
      <div class="p-3" :class="profile.subPanelClass">
        <p class="text-[11px]" :class="profile.mutedTextClass">Active Jobs</p>
        <p class="text-lg font-bold tabular-nums mt-0.5" :class="profile.headingClass">
          {{ stats?.activeJobs ?? 0 }}
        </p>
      </div>
      <div class="p-3" :class="profile.subPanelClass">
        <p class="text-[11px]" :class="profile.mutedTextClass">Paused / Draft</p>
        <p class="text-lg font-bold tabular-nums mt-0.5" :class="profile.headingClass">
          {{ stats?.inactiveJobs ?? 0 }}
        </p>
      </div>
    </div>
  </section>

  <section
    v-else-if="mode === 'shortcuts'"
    class="p-6 space-y-4"
    :class="profile.spotlightCardClass"
  >
    <!-- Mode 2: Spotlight Hero Card (Pillio / PolicyPilot / Bold Poster Accent) -->
    <div class="flex items-center justify-between gap-2">
      <div>
        <h2 class="text-base font-bold">{{ headline || 'Recruitment Shortcuts' }}</h2>
        <p class="text-xs opacity-80">Jump straight into screening &amp; sourcing</p>
      </div>
      <NuxtLink
        to="/employer/candidates"
        class="w-7 h-7 rounded-full bg-white/15 hover:bg-white/25 flex items-center justify-center text-xs transition shrink-0"
        aria-label="Open ATS"
      >
        &#8599;
      </NuxtLink>
    </div>

    <!-- Optional Pillio-style Progress Readout Bar -->
    <div v-if="showProgress" class="space-y-1.5 pt-1">
      <div class="flex items-center justify-between text-xs font-bold">
        <span>Profile &amp; Portal Readiness</span>
        <span class="tabular-nums">{{ profileCompletion }}%</span>
      </div>
      <div class="h-3 w-full rounded-full bg-white/20 overflow-hidden p-0.5">
        <div
          class="h-full rounded-full bg-white transition-all duration-300"
          :style="{ width: `${Math.min(100, Math.max(8, profileCompletion))}%` }"
        />
      </div>
    </div>

    <div class="grid grid-cols-2 gap-2.5 text-xs">
      <NuxtLink
        to="/employer/candidates"
        class="p-3 rounded-xl bg-white/15 hover:bg-white/25 transition block"
      >
        <span class="block text-lg font-extrabold tabular-nums">
          {{ stats?.applications ?? 0 }}
        </span>
        <span class="opacity-85">ATS Applicants</span>
      </NuxtLink>
      <NuxtLink
        to="/employer/talent-search"
        class="p-3 rounded-xl bg-white/15 hover:bg-white/25 transition block"
      >
        <span class="block text-lg font-extrabold tabular-nums">
          {{ stats?.teamMembersCount ?? 0 }}
        </span>
        <span class="opacity-85">Team &amp; Search</span>
      </NuxtLink>
    </div>

    <NuxtLink
      to="/employer/jobs/create"
      class="block w-full py-2.5 text-center text-xs font-bold rounded-xl bg-white/20 hover:bg-white/30 transition"
    >
      + Publish New Job Opening
    </NuxtLink>
  </section>

  <section
    v-else-if="mode === 'team'"
    class="p-6 space-y-4"
    :class="cardClass"
    :style="cardSurfaceStyle"
  >
    <!-- Mode 3: Team Roster & Credit Summary (PolicyPilot Performance Card) -->
    <div class="flex items-center justify-between gap-2">
      <div>
        <h2 class="text-base font-bold" :class="profile.headingClass">
          Recruiter Team &amp; Credits
        </h2>
        <p class="text-xs" :class="profile.mutedTextClass">
          Sub-recruiter seats &amp; wallet balance
        </p>
      </div>
      <NuxtLink
        to="/employer/team"
        class="w-7 h-7 rounded-full border flex items-center justify-center text-xs transition shrink-0"
        :class="[profile.dividerClass, profile.bodyTextClass]"
        aria-label="Manage team"
      >
        &#8599;
      </NuxtLink>
    </div>

    <div class="grid grid-cols-3 gap-2 text-center">
      <div class="p-2.5" :class="profile.subPanelClass">
        <span class="block text-sm font-extrabold tabular-nums" :class="profile.headingClass">
          {{ walletSummary?.total_credits ?? 0 }}
        </span>
        <span class="text-[10px]" :class="profile.mutedTextClass">Credits</span>
      </div>
      <div class="p-2.5" :class="profile.subPanelClass">
        <span class="block text-sm font-extrabold tabular-nums" :class="profile.headingClass">
          {{ walletSummary?.email_credits ?? 0 }}
        </span>
        <span class="text-[10px]" :class="profile.mutedTextClass">Email</span>
      </div>
      <div class="p-2.5" :class="profile.subPanelClass">
        <span class="block text-sm font-extrabold tabular-nums" :class="profile.headingClass">
          {{ walletSummary?.sms_credits ?? 0 }}
        </span>
        <span class="text-[10px]" :class="profile.mutedTextClass">SMS</span>
      </div>
    </div>

    <div v-if="teamRoster.length > 0" class="space-y-2">
      <div
        v-for="member in teamRoster.slice(0, 4)"
        :key="member.id"
        class="p-2.5 flex items-center justify-between gap-2 text-xs"
        :class="profile.subPanelClass"
      >
        <div class="flex items-center gap-2.5 min-w-0">
          <span
            class="w-7 h-7 rounded-full flex items-center justify-center text-[11px] font-bold shrink-0"
            :class="profile.badgeClass"
          >
            {{
              String(member.fullname || 'TM')
                .slice(0, 2)
                .toUpperCase()
            }}
          </span>
          <div class="min-w-0">
            <p class="font-semibold truncate" :class="profile.headingClass">
              {{ member.fullname }}
            </p>
            <p class="text-[10px] truncate" :class="profile.mutedTextClass">{{ member.email }}</p>
          </div>
        </div>
        <span class="text-[10px] font-bold uppercase shrink-0" :class="profile.mutedTextClass">
          {{ String(member.role_label || 'recruiter').replace(/_/g, ' ') }}
        </span>
      </div>
    </div>
    <div
      v-else
      class="p-3.5 text-center text-xs"
      :class="[profile.subPanelClass, profile.mutedTextClass]"
    >
      Only owner account active. Invite sub-recruiters from
      <NuxtLink to="/employer/team" class="font-semibold underline">Team Management</NuxtLink>.
    </div>
  </section>

  <section
    v-else-if="mode === 'openings'"
    class="p-6 space-y-3.5"
    :class="cardClass"
    :style="cardSurfaceStyle"
  >
    <!-- Mode 4: Compact Current Vacancies List (HirePrice Sidebar Card) -->
    <div class="flex items-center justify-between gap-2">
      <h2 class="text-base font-bold" :class="profile.headingClass">Current Vacancies</h2>
      <ThemeViewAllLink to="/employer/jobs" label="View All" :count="stats?.totalJobs ?? 0" />
    </div>

    <div
      v-if="recentJobs.length === 0"
      class="p-4 text-center text-xs"
      :class="[profile.subPanelClass, profile.mutedTextClass]"
    >
      No openings published yet.
    </div>

    <div v-else class="space-y-2.5">
      <NuxtLink
        v-for="job in recentJobs.slice(0, 4)"
        :key="job.id"
        :to="`/employer/jobs/${job.id}/edit`"
        class="p-3 flex items-center justify-between gap-2.5 transition"
        :class="[profile.subPanelClass, profile.cardHoverClass]"
      >
        <div class="min-w-0">
          <p class="text-xs font-bold truncate" :class="profile.headingClass">{{ job.title }}</p>
          <p class="text-[11px] truncate" :class="profile.mutedTextClass">
            {{ job.applications_count ?? 0 }} applicants &bull; {{ job.views_count ?? 0 }} views
          </p>
        </div>
        <span class="text-[11px] font-semibold shrink-0 text-primary-600">Edit</span>
      </NuxtLink>
    </div>
  </section>

  <section v-else class="p-6 space-y-3.5" :class="cardClass" :style="cardSurfaceStyle">
    <!-- Mode 5: Action Alerts Queue (Pillio Refill Alerts Card) -->
    <div class="flex items-center justify-between gap-2">
      <h2 class="text-base font-bold" :class="profile.headingClass">Action Queue</h2>
      <NuxtLink
        to="/employer/jobs"
        class="px-2.5 py-0.5 text-[11px] font-semibold"
        :class="profile.outlineBtnClass"
      >
        View All
      </NuxtLink>
    </div>

    <div class="space-y-2 text-xs">
      <NuxtLink
        to="/employer/profile"
        class="p-3 flex items-center justify-between gap-2 transition"
        :class="[profile.subPanelClass, profile.cardHoverClass]"
      >
        <div>
          <p class="font-bold" :class="profile.headingClass">Brand Profile Completion</p>
          <p class="text-[11px]" :class="profile.mutedTextClass">
            {{ profileCompletion }}% completed
          </p>
        </div>
        <span class="font-bold text-primary-600 shrink-0">Update</span>
      </NuxtLink>
      <NuxtLink
        to="/employer/candidates"
        class="p-3 flex items-center justify-between gap-2 transition"
        :class="[profile.subPanelClass, profile.cardHoverClass]"
      >
        <div>
          <p class="font-bold" :class="profile.headingClass">ATS Candidate Review</p>
          <p class="text-[11px]" :class="profile.mutedTextClass">
            {{ stats?.applications ?? 0 }} total applications
          </p>
        </div>
        <span class="font-bold text-primary-600 shrink-0">Review</span>
      </NuxtLink>
      <NuxtLink
        to="/employer/jobs"
        class="p-3 flex items-center justify-between gap-2 transition"
        :class="[profile.subPanelClass, profile.cardHoverClass]"
      >
        <div>
          <p class="font-bold" :class="profile.headingClass">Paused / Draft Roles</p>
          <p class="text-[11px]" :class="profile.mutedTextClass">
            {{ stats?.inactiveJobs ?? 0 }} awaiting activation
          </p>
        </div>
        <span class="font-bold text-primary-600 shrink-0">Open</span>
      </NuxtLink>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import ThemeViewAllLink from '~/components/ui/ThemeViewAllLink.vue';

interface Props {
  mode: 'pulse' | 'shortcuts' | 'team' | 'openings' | 'alerts';
  headline?: string;
  showProgress?: boolean;
  stats?: Record<string, any> | null;
  recentJobs?: Array<Record<string, any>>;
  teamRoster?: Array<Record<string, any>>;
  walletSummary?: Record<string, any> | null;
}

const props = withDefaults(defineProps<Props>(), {
  headline: '',
  showProgress: false,
  stats: null,
  recentJobs: () => [],
  teamRoster: () => [],
  walletSummary: null,
});

const { profile, cardClass, cardSurfaceStyle } = useResolvedSectionTheme('employer-dashboard');

const profileCompletion = computed(() => Number(props.stats?.profileCompletion ?? 0));
const activeRatio = computed(() => {
  const total = Number(props.stats?.totalJobs ?? 0);
  const active = Number(props.stats?.activeJobs ?? 0);
  if (total <= 0) return 0;
  return Math.round((active / total) * 100);
});
</script>
