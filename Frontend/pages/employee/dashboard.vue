<template>
  <NuxtLayout name="theme">
    <component :is="dashboardLayout" :company="employee?.company" :employee="employee">
      <div class="grid gap-4" :class="statsGridClass">
        <article v-for="card in statCards" :key="card.key" class="p-5" :class="cardClass">
          <p
            class="text-xs font-semibold uppercase tracking-[0.2em]"
            :class="profile.mutedTextClass"
          >
            {{ card.label }}
          </p>
          <p class="mt-3 text-3xl font-bold" :class="profile.headingClass">{{ card.value }}</p>
          <p
            v-if="statsLayout !== 'compact_strip'"
            class="mt-2 text-xs"
            :class="profile.mutedTextClass"
          >
            {{ card.caption }}
          </p>
        </article>
      </div>

      <div class="grid gap-6 lg:grid-cols-[1.15fr_0.85fr]">
        <section class="p-6 space-y-5" :class="cardClass">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2 flex-wrap">
              <p
                class="text-sm font-semibold uppercase tracking-[0.2em]"
                :class="profile.mutedTextClass"
              >
                Career Workspace
              </p>
              <span
                v-if="employee?.membership"
                class="px-2.5 py-0.5 text-[11px] font-semibold capitalize"
                :class="profile.badgeClass"
              >
                {{ employee.membership.approval_status }} &bull;
                {{ employee.membership.employee_code }}
              </span>
            </div>
            <div class="flex flex-wrap gap-2">
              <NuxtLink
                to="/employee/profile"
                class="px-3 py-1.5 text-xs"
                :class="profile.primaryBtnClass"
              >
                Edit Profile
              </NuxtLink>
              <NuxtLink
                to="/employee/resume-builder"
                class="px-3 py-1.5 text-xs"
                :class="profile.outlineBtnClass"
              >
                Resume Builder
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
          <div v-if="myApplications.length > 0" class="space-y-3">
            <h3 class="text-sm font-bold" :class="profile.headingClass">
              My Job Applications &amp; Interviews
            </h3>
            <div
              v-for="app in myApplications"
              :key="app.id"
              class="rounded-xl border p-4 space-y-2"
              :class="profile.dividerClass"
            >
              <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                  <NuxtLink
                    :to="`/jobs/${app.job_posting?.slug}`"
                    class="font-bold hover:text-primary-600 transition"
                    :class="profile.headingClass"
                  >
                    {{ app.job_posting?.title }}
                  </NuxtLink>
                  <p class="text-xs" :class="profile.mutedTextClass">
                    {{ app.job_posting?.display_company_name }}
                  </p>
                </div>
                <div class="flex items-center gap-2">
                  <span class="px-2.5 py-0.5 text-xs font-semibold" :class="profile.badgeClass">
                    {{ app.current_stage?.name || app.status }}
                  </span>
                  <NuxtLink
                    :to="`/chat?application_id=${app.id}`"
                    class="text-xs font-semibold hover:underline"
                    :class="profile.bodyTextClass"
                  >
                    Chat
                  </NuxtLink>
                </div>
              </div>

              <div
                v-for="iv in app.interviews || []"
                :key="iv.id"
                class="mt-2 p-3 rounded-xl border text-xs flex flex-wrap items-center justify-between gap-2"
                :class="[profile.dividerClass, profile.bodyTextClass]"
              >
                <div>
                  <strong class="capitalize">
                    {{ iv.interview_type.replace(/_/g, ' ') }} Interview
                  </strong>
                  &bull; {{ new Date(iv.scheduled_at).toLocaleString() }}
                  <span class="ml-1 font-semibold capitalize">({{ iv.status }})</span>
                </div>
                <div class="flex items-center gap-2">
                  <button
                    v-if="iv.status === 'scheduled'"
                    type="button"
                    class="px-2.5 py-1 bg-emerald-600 text-white rounded cursor-pointer"
                    @click="respondInterview(iv.id, 'accepted')"
                  >
                    Accept
                  </button>
                  <button
                    v-if="iv.status === 'scheduled'"
                    type="button"
                    class="px-2.5 py-1 border rounded cursor-pointer"
                    :class="profile.outlineBtnClass"
                    @click="respondInterview(iv.id, 'declined')"
                  >
                    Decline
                  </button>
                  <button
                    type="button"
                    class="text-primary-600 hover:underline font-semibold cursor-pointer"
                    @click="downloadInterviewIcs(iv.id)"
                  >
                    .ics
                  </button>
                </div>
              </div>

              <div
                v-for="off in app.offer_letters || []"
                :key="off.id"
                class="mt-2 p-3 rounded-xl border border-emerald-500/30 bg-emerald-500/10 text-xs flex flex-wrap items-center justify-between gap-2"
              >
                <div :class="profile.bodyTextClass">
                  <strong>Offer Letter</strong> &bull; {{ off.currency }} {{ off.offered_ctc }}
                  <span class="ml-1 font-semibold capitalize">({{ off.status }})</span>
                </div>
                <div class="flex items-center gap-2">
                  <button
                    v-if="off.status === 'sent'"
                    type="button"
                    class="px-2.5 py-1 bg-emerald-700 text-white rounded cursor-pointer"
                    @click="respondOffer(off.id, 'accepted')"
                  >
                    Accept Offer
                  </button>
                  <button
                    v-if="off.status === 'sent'"
                    type="button"
                    class="px-2.5 py-1 border border-rose-400 text-rose-600 rounded cursor-pointer"
                    @click="respondOffer(off.id, 'declined')"
                  >
                    Decline
                  </button>
                  <button
                    type="button"
                    class="text-emerald-600 hover:underline font-semibold cursor-pointer"
                    @click="downloadOfferPdf(off.id)"
                  >
                    PDF
                  </button>
                </div>
              </div>
            </div>
          </div>

          <div v-if="recommendedJobsList.length > 0" class="space-y-3">
            <h3 class="text-sm font-bold" :class="profile.headingClass">
              Recommended Jobs on {{ portalInfo?.companyName || 'Portal' }}
            </h3>
            <NuxtLink
              v-for="job in recommendedJobsList"
              :key="job.id"
              :to="`/jobs/${job.slug}`"
              class="block rounded-xl border p-4 transition"
              :class="[profile.dividerClass, profile.cardHoverClass]"
            >
              <div class="flex items-center justify-between gap-2">
                <div>
                  <h4 class="font-bold" :class="profile.headingClass">{{ job.title }}</h4>
                  <p class="text-xs" :class="profile.mutedTextClass">
                    {{ job.display_company_name }} &bull; {{ job.location_text || job.work_mode }}
                  </p>
                </div>
                <span class="text-xs font-semibold text-primary-600">View &rarr;</span>
              </div>
            </NuxtLink>
          </div>

          <div v-else class="space-y-4">
            <div class="rounded-xl border p-4" :class="profile.dividerClass">
              <h3 class="text-base font-semibold" :class="profile.headingClass">
                Complete your profile
              </h3>
              <p class="mt-1.5 text-sm leading-6" :class="profile.mutedTextClass">
                Upload your resume to auto-extract experience, skills, and unlock personalized
                matches.
              </p>
              <NuxtLink
                to="/employee/profile"
                class="inline-block mt-3 text-xs font-semibold text-primary-600 hover:underline"
              >
                Open Profile &amp; Resume Upload &rarr;
              </NuxtLink>
            </div>
            <div class="rounded-xl border p-4" :class="profile.dividerClass">
              <h3 class="text-base font-semibold" :class="profile.headingClass">
                Browse all open jobs
              </h3>
              <p class="mt-1.5 text-sm leading-6" :class="profile.mutedTextClass">
                Search open roles across {{ portalInfo?.companyName || 'this portal' }} and save
                favorites.
              </p>
              <NuxtLink
                to="/jobs"
                class="inline-block mt-3 text-xs font-semibold text-primary-600 hover:underline"
              >
                Explore Open Roles &rarr;
              </NuxtLink>
            </div>
          </div>
        </section>

        <section class="p-6" :class="cardClass">
          <p
            class="text-sm font-semibold uppercase tracking-[0.2em]"
            :class="profile.mutedTextClass"
          >
            Portal details
          </p>
          <dl class="mt-5 space-y-4 text-sm">
            <div>
              <dt class="font-medium" :class="profile.mutedTextClass">Employee name</dt>
              <dd class="mt-1 text-base font-semibold" :class="profile.headingClass">
                {{ employee?.fullname }}
              </dd>
            </div>
            <div v-if="employee?.headline">
              <dt class="font-medium" :class="profile.mutedTextClass">Headline</dt>
              <dd class="mt-1 text-sm font-semibold" :class="profile.headingClass">
                {{ employee.headline }}
              </dd>
            </div>
            <div>
              <dt class="font-medium" :class="profile.mutedTextClass">Email</dt>
              <dd class="mt-1 break-all text-base font-semibold" :class="profile.headingClass">
                {{ employee?.email }}
              </dd>
            </div>
            <div>
              <dt class="font-medium" :class="profile.mutedTextClass">Mobile number</dt>
              <dd class="mt-1 text-base font-semibold" :class="profile.headingClass">
                {{ employee?.mobile_number }}
              </dd>
            </div>
            <div v-if="employee?.resume_file_name">
              <dt class="font-medium" :class="profile.mutedTextClass">Resume File</dt>
              <dd class="mt-1 text-sm font-semibold" :class="profile.headingClass">
                {{ employee.resume_file_name }}
              </dd>
            </div>
          </dl>

          <button
            type="button"
            class="mt-6 w-full py-3 text-sm cursor-pointer"
            :class="buttonClass"
            @click="handleLogout"
          >
            Logout
          </button>
        </section>
      </div>
    </component>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { getApiBaseUrl, getCurrentHostname, portalFetch } from '~/utils/api';

definePageMeta({
  layout: false,
  middleware: ['employee-auth'],
});

const { resolveThemeComponent } = useThemeConfig();
const { token, employee, dashboardStats, portalInfo, fetchDashboard, logout } = useEmployeeAuth();

const { profile, cardClass, buttonClass, statsLayout } =
  useResolvedSectionTheme('employee-dashboard');

const statsGridClass = computed(() => {
  if (statsLayout.value === 'grid_2') return 'grid-cols-1 md:grid-cols-2';
  if (statsLayout.value === 'compact_strip') return 'grid-cols-2 md:grid-cols-4';
  return 'md:grid-cols-2 xl:grid-cols-4';
});

const dashData: any = await fetchDashboard();
const recommendedJobsList = computed<Array<Record<string, any>>>(
  () => dashData?.recommendedJobsList || [],
);
const myApplications = ref<Array<Record<string, any>>>([]);

const loadApplications = async () => {
  if (!token.value) return;
  try {
    const res = await portalFetch<any>('/api/employee/applications', { token: token.value });
    myApplications.value = res?.data?.data || [];
  } catch {
    myApplications.value = [];
  }
};

const respondInterview = async (id: number, status: 'accepted' | 'declined') => {
  await portalFetch(`/api/employee/interviews/${id}/respond`, {
    method: 'PATCH',
    token: token.value,
    body: { status },
  });
  await loadApplications();
};

const respondOffer = async (id: number, status: 'accepted' | 'declined') => {
  await portalFetch(`/api/employee/offers/${id}/respond`, {
    method: 'PATCH',
    token: token.value,
    body: { status },
  });
  await loadApplications();
};

const downloadAuthFile = async (apiPath: string, filename: string) => {
  const baseUrl = getApiBaseUrl().replace(/\/$/, '');
  const resp = await fetch(`${baseUrl}${apiPath}`, {
    headers: {
      Authorization: `Bearer ${token.value}`,
      'X-Portal-Hostname': getCurrentHostname(),
    },
  });
  if (!resp.ok) return;
  const blob = await resp.blob();
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = filename;
  document.body.appendChild(a);
  a.click();
  a.remove();
  URL.revokeObjectURL(url);
};

const downloadInterviewIcs = (id: number) =>
  downloadAuthFile(`/api/employee/interviews/${id}/ics`, `interview-${id}.ics`);
const downloadOfferPdf = (id: number) =>
  downloadAuthFile(`/api/employee/offers/${id}/pdf`, `offer-letter-${id}.pdf`);

onMounted(loadApplications);

const dashboardLayout = computed(() => resolveThemeComponent('employee-dashboard'));

const statCards = computed(() => [
  {
    key: 'profileCompletion',
    label: 'Profile completion',
    value: `${dashboardStats.value?.profileCompletion || 0}%`,
    caption: 'Keep your account ready for faster applications.',
  },
  {
    key: 'recommendedJobs',
    label: 'Recommended jobs',
    value: dashboardStats.value?.recommendedJobs || 0,
    caption: 'Fresh matches based on your company portal.',
  },
  {
    key: 'savedJobs',
    label: 'Saved jobs',
    value: dashboardStats.value?.savedJobs || 0,
    caption: 'Shortlisted opportunities across the portal.',
  },
  {
    key: 'applications',
    label: 'Applications',
    value: dashboardStats.value?.applications || 0,
    caption: 'Track the roles you have already pursued.',
  },
]);

const handleLogout = async () => {
  await logout();
  await navigateTo('/employee/login');
};

useHead({
  title: 'Employee Dashboard',
});
</script>
