<template>
  <section
    v-if="mode === 'workspace'"
    class="p-6 space-y-6"
    :class="cardClass"
    :style="cardSurfaceStyle"
  >
    <!-- Panel 1: Main Career Applications, Interviews, Offers & Recommended Jobs -->
    <div
      class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b"
      :class="profile.dividerClass"
    >
      <div class="flex items-center gap-2.5 flex-wrap">
        <p :class="profile.kickerClass">Career Workspace</p>
        <ThemeStatusBadge
          v-if="employee?.membership"
          :label="`${employee.membership.approval_status} · ${employee.membership.employee_code}`"
          :tone="employee.membership.approval_status === 'approved' ? 'success' : 'warning'"
          dot
        />
      </div>
      <div class="flex flex-wrap gap-2">
        <NuxtLink to="/employee/profile" class="px-3 py-1.5 text-xs" :class="buttonClass">
          Edit Profile
        </NuxtLink>
        <NuxtLink
          to="/employee/resume-builder"
          class="px-3 py-1.5 text-xs"
          :class="profile.outlineBtnClass"
        >
          Resume Builder
        </NuxtLink>
        <NuxtLink
          to="/employee/subscription"
          class="px-3 py-1.5 text-xs"
          :class="profile.outlineBtnClass"
        >
          Subscription
        </NuxtLink>
        <NuxtLink to="/chat" class="px-3 py-1.5 text-xs" :class="profile.outlineBtnClass">
          Messages
        </NuxtLink>
        <NuxtLink
          v-if="employee?.public_slug && employee?.is_public_profile"
          :to="`/@${employee.public_slug}`"
          class="px-3 py-1.5 text-xs"
          :class="profile.outlineBtnClass"
        >
          Public @Profile
        </NuxtLink>
      </div>
    </div>

    <!-- Applications, Interviews & Offers -->
    <div v-if="showApplications && myApplications.length > 0" class="space-y-3">
      <div class="flex items-center justify-between gap-2">
        <h3 class="text-sm font-bold" :class="profile.headingClass">
          My Job Applications &amp; Interviews
        </h3>
        <ThemeViewAllLink to="/jobs" label="Find More Roles" :count="myApplications.length" />
      </div>

      <div
        v-for="app in myApplications"
        :key="app.id"
        class="p-4 space-y-2.5"
        :class="profile.subPanelClass"
      >
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div>
            <NuxtLink
              :to="`/jobs/${app.job_posting?.slug}`"
              class="font-bold hover:underline transition"
              :class="profile.headingClass"
            >
              {{ app.job_posting?.title }}
            </NuxtLink>
            <p class="text-xs" :class="profile.mutedTextClass">
              {{ app.job_posting?.display_company_name }}
            </p>
          </div>
          <div class="flex items-center gap-2">
            <ThemeStatusBadge :label="app.current_stage?.name || app.status" tone="primary" dot />
            <NuxtLink
              :to="`/chat?application_id=${app.id}`"
              class="text-xs font-semibold hover:underline"
              :class="profile.isDark ? 'text-primary-400' : 'text-primary-600'"
            >
              Chat
            </NuxtLink>
          </div>
        </div>

        <div
          v-for="iv in app.interviews || []"
          :key="iv.id"
          class="mt-2 p-3 border text-xs flex flex-wrap items-center justify-between gap-2"
          :class="[cardClass, profile.bodyTextClass]"
        >
          <div>
            <strong class="capitalize" :class="profile.headingClass">
              {{ iv.interview_type.replace(/_/g, ' ') }} Interview
            </strong>
            &bull;
            {{
              new Date(iv.scheduled_at).toLocaleString('en-GB', {
                dateStyle: 'medium',
                timeStyle: 'short',
                timeZone: 'UTC',
              })
            }}
            <span class="ml-1 font-semibold capitalize">({{ iv.status }})</span>
          </div>
          <div class="flex items-center gap-2">
            <button
              v-if="iv.status === 'scheduled'"
              type="button"
              class="px-2.5 py-1 text-xs"
              :class="buttonClass"
              @click="$emit('respondInterview', iv.id, 'accepted')"
            >
              Accept
            </button>
            <button
              v-if="iv.status === 'scheduled'"
              type="button"
              class="px-2.5 py-1 text-xs"
              :class="profile.outlineBtnClass"
              @click="$emit('respondInterview', iv.id, 'declined')"
            >
              Decline
            </button>
            <button
              type="button"
              class="font-semibold hover:underline cursor-pointer"
              :class="profile.isDark ? 'text-primary-400' : 'text-primary-600'"
              @click="$emit('downloadInterviewIcs', iv.id)"
            >
              .ics
            </button>
          </div>
        </div>

        <div
          v-for="off in app.offer_letters || []"
          :key="off.id"
          class="mt-2 p-3 text-xs flex flex-wrap items-center justify-between gap-2"
          :class="profile.bannerSuccessClass"
        >
          <div>
            <strong>Offer Letter</strong> &bull; {{ off.currency }} {{ off.offered_ctc }}
            <span class="ml-1 font-semibold capitalize">({{ off.status }})</span>
          </div>
          <div class="flex items-center gap-2">
            <button
              v-if="off.status === 'sent'"
              type="button"
              class="px-2.5 py-1 text-xs"
              :class="buttonClass"
              @click="$emit('respondOffer', off.id, 'accepted')"
            >
              Accept Offer
            </button>
            <button
              v-if="off.status === 'sent'"
              type="button"
              class="px-2.5 py-1 text-xs"
              :class="profile.dangerBtnClass"
              @click="$emit('respondOffer', off.id, 'declined')"
            >
              Decline
            </button>
            <button
              type="button"
              class="font-semibold hover:underline cursor-pointer"
              @click="$emit('downloadOfferPdf', off.id)"
            >
              PDF
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Recommended Jobs -->
    <div v-if="showRecommendedJobs && recommendedJobsList.length > 0" class="space-y-3">
      <div class="flex items-center justify-between gap-2">
        <h3 class="text-sm font-bold" :class="profile.headingClass">
          Recommended Jobs on {{ companyName || 'Portal' }}
        </h3>
        <ThemeViewAllLink
          to="/jobs"
          label="See All Jobs"
          :count="dashboardStats?.recommendedJobs"
        />
      </div>

      <NuxtLink
        v-for="job in recommendedJobsList"
        :key="job.id"
        :to="`/jobs/${job.slug}`"
        class="block p-4 transition"
        :class="[profile.subPanelClass, profile.cardHoverClass]"
      >
        <div class="flex items-center justify-between gap-2">
          <div class="min-w-0">
            <h4 class="font-bold truncate" :class="profile.headingClass">{{ job.title }}</h4>
            <p class="text-xs truncate" :class="profile.mutedTextClass">
              {{ job.display_company_name }} &bull; {{ job.location_text || job.work_mode }}
            </p>
          </div>
          <span
            class="text-xs font-semibold shrink-0"
            :class="profile.isDark ? 'text-primary-400' : 'text-primary-600'"
          >
            View &rarr;
          </span>
        </div>
      </NuxtLink>
    </div>

    <div
      v-else-if="(!showApplications || myApplications.length === 0) && showRecommendedJobs"
      class="space-y-4"
    >
      <ThemeEmptyState
        icon="briefcase"
        title="Ready for your next role"
        description="Complete your profile or upload a resume to get matched with active openings."
        action-label="Explore Open Jobs"
        action-to="/jobs"
      />
    </div>
  </section>

  <section
    v-else-if="mode === 'identity'"
    class="p-6 space-y-5 h-fit"
    :class="cardClass"
    :style="cardSurfaceStyle"
  >
    <!-- Panel 2: Account Identity Card -->
    <div class="border-b pb-3" :class="profile.dividerClass">
      <p :class="profile.kickerClass">Portal Identity</p>
      <h2 class="text-base mt-1" :class="profile.headingClass">Account Details</h2>
    </div>

    <div class="space-y-1.5">
      <div class="flex items-center justify-between text-xs">
        <span class="font-semibold" :class="profile.bodyTextClass">Profile Strength</span>
        <span class="font-bold tabular-nums" :class="profile.headingClass">
          {{ dashboardStats?.profileCompletion || 0 }}%
        </span>
      </div>
      <div
        class="h-2 w-full rounded-full overflow-hidden"
        :class="profile.isDark ? 'bg-slate-800' : 'bg-slate-100'"
      >
        <div
          class="h-full rounded-full bg-emerald-500 transition-all duration-300"
          :style="{
            width: `${Math.min(100, Number(dashboardStats?.profileCompletion || 0))}%`,
          }"
        />
      </div>
    </div>

    <dl class="space-y-3.5 text-sm">
      <div>
        <dt class="text-xs font-medium" :class="profile.mutedTextClass">Employee Name</dt>
        <dd class="mt-0.5 font-semibold" :class="profile.headingClass">
          {{ employee?.fullname }}
        </dd>
      </div>
      <div v-if="employee?.headline">
        <dt class="text-xs font-medium" :class="profile.mutedTextClass">Headline</dt>
        <dd class="mt-0.5 font-semibold" :class="profile.headingClass">
          {{ employee.headline }}
        </dd>
      </div>
      <div>
        <dt class="text-xs font-medium" :class="profile.mutedTextClass">Email</dt>
        <dd class="mt-0.5 break-all font-semibold" :class="profile.headingClass">
          {{ employee?.email }}
        </dd>
      </div>
      <div>
        <dt class="text-xs font-medium" :class="profile.mutedTextClass">Mobile Number</dt>
        <dd class="mt-0.5 font-semibold" :class="profile.headingClass">
          {{ employee?.mobile_number }}
        </dd>
      </div>
      <div v-if="employee?.resume_file_name">
        <dt class="text-xs font-medium" :class="profile.mutedTextClass">Resume File</dt>
        <dd class="mt-0.5 text-xs font-mono" :class="profile.bodyTextClass">
          {{ employee.resume_file_name }}
        </dd>
      </div>
    </dl>

    <button
      type="button"
      class="w-full py-2.5 text-sm cursor-pointer"
      :class="profile.dangerBtnClass"
      @click="$emit('logout')"
    >
      Logout
    </button>
  </section>

  <section v-else class="p-6 space-y-3.5" :class="profile.spotlightCardClass">
    <!-- Panel 3: Career Toolkit Spotlight Card -->
    <div class="flex items-center justify-between gap-2">
      <div>
        <h3 class="text-base font-bold">Career Toolkit</h3>
        <p class="text-xs opacity-80">Update resume &amp; browse open positions</p>
      </div>
      <NuxtLink
        to="/employee/resume-builder"
        class="w-7 h-7 rounded-full bg-white/15 hover:bg-white/25 flex items-center justify-center text-xs transition shrink-0"
        aria-label="Open Resume Builder"
      >
        &#8599;
      </NuxtLink>
    </div>

    <div class="space-y-1.5 pt-0.5">
      <div class="flex items-center justify-between text-xs font-bold">
        <span>Readiness Score</span>
        <span class="tabular-nums">{{ dashboardStats?.profileCompletion || 0 }}%</span>
      </div>
      <div class="h-2.5 w-full rounded-full bg-white/20 overflow-hidden p-0.5">
        <div
          class="h-full rounded-full bg-white transition-all duration-300"
          :style="{
            width: `${Math.min(100, Math.max(8, Number(dashboardStats?.profileCompletion || 0)))}%`,
          }"
        />
      </div>
    </div>

    <div class="grid grid-cols-2 gap-2.5 text-xs">
      <NuxtLink
        to="/employee/profile"
        class="p-3 rounded-xl bg-white/15 hover:bg-white/25 transition block"
      >
        <span class="block font-bold">Update Profile</span>
        <span class="opacity-80">Skills &amp; CV</span>
      </NuxtLink>
      <NuxtLink to="/jobs" class="p-3 rounded-xl bg-white/15 hover:bg-white/25 transition block">
        <span class="block font-bold">Explore Jobs</span>
        <span class="opacity-80">{{ dashboardStats?.recommendedJobs || 0 }} matches</span>
      </NuxtLink>
    </div>
  </section>
</template>

<script setup lang="ts">
import ThemeStatusBadge from '~/components/ui/ThemeStatusBadge.vue';
import ThemeViewAllLink from '~/components/ui/ThemeViewAllLink.vue';
import ThemeEmptyState from '~/components/website/shared/ThemeEmptyState.vue';

interface Props {
  mode: 'workspace' | 'identity' | 'toolkit';
  employee?: Record<string, any> | null;
  dashboardStats?: Record<string, any> | null;
  companyName?: string | null;
  myApplications?: Array<Record<string, any>>;
  recommendedJobsList?: Array<Record<string, any>>;
  showApplications?: boolean;
  showRecommendedJobs?: boolean;
}

withDefaults(defineProps<Props>(), {
  employee: null,
  dashboardStats: null,
  companyName: null,
  myApplications: () => [],
  recommendedJobsList: () => [],
  showApplications: true,
  showRecommendedJobs: true,
});

defineEmits<{
  respondInterview: [id: number, status: 'accepted' | 'declined'];
  respondOffer: [id: number, status: 'accepted' | 'declined'];
  downloadInterviewIcs: [id: number];
  downloadOfferPdf: [id: number];
  logout: [];
}>();

const { profile, cardClass, cardSurfaceStyle, buttonClass } =
  useResolvedSectionTheme('employee-dashboard');
</script>
