<template>
  <NuxtLayout name="theme">
    <component :is="dashboardLayout" :company="employee?.company" :employee="employee">
      <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <article
          v-for="card in statCards"
          :key="card.key"
          class="rounded-[1.5rem] border border-slate-200 bg-white p-5 shadow-lg shadow-slate-100/80"
        >
          <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-500">
            {{ card.label }}
          </p>
          <p class="mt-3 text-3xl font-semibold text-slate-900">{{ card.value }}</p>
          <p class="mt-2 text-sm text-slate-500">{{ card.caption }}</p>
        </article>
      </div>

      <div class="grid gap-6 lg:grid-cols-[1.15fr_0.85fr]">
        <section
          class="rounded-[1.75rem] border border-slate-200 bg-white p-6 shadow-lg shadow-slate-100/80 space-y-5"
        >
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
              <p class="text-sm font-semibold uppercase tracking-[0.24em] text-slate-500">
                Career Workspace
              </p>
              <span
                v-if="employee?.membership"
                class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 capitalize"
              >
                {{ employee.membership.approval_status }} • {{ employee.membership.employee_code }}
              </span>
            </div>
            <div class="flex flex-wrap gap-2">
              <NuxtLink
                to="/employee/profile"
                class="px-3 py-1.5 rounded-xl bg-primary-600 text-white text-xs font-semibold"
                >Edit Profile</NuxtLink
              >
              <NuxtLink
                to="/employee/resume-builder"
                class="px-3 py-1.5 rounded-xl border border-slate-300 text-slate-700 text-xs font-semibold"
                >Resume Builder</NuxtLink
              >
              <NuxtLink
                to="/chat"
                class="px-3 py-1.5 rounded-xl border border-slate-300 text-slate-700 text-xs font-semibold"
                >Messages</NuxtLink
              >
              <NuxtLink
                v-if="employee?.public_slug && employee?.is_public_profile"
                :to="`/@${employee.public_slug}`"
                class="px-3 py-1.5 rounded-xl border border-slate-300 text-primary-600 text-xs font-semibold"
                >Public @Profile</NuxtLink
              >
            </div>
          </div>

          <!-- Applications, Interviews & Offers -->
          <div v-if="myApplications.length > 0" class="space-y-3">
            <h3 class="text-sm font-bold text-slate-800">My Job Applications & Interviews</h3>
            <div
              v-for="app in myApplications"
              :key="app.id"
              class="rounded-2xl border border-slate-200 p-4 space-y-2"
            >
              <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                  <NuxtLink
                    :to="`/jobs/${app.job_posting?.slug}`"
                    class="font-bold text-slate-900 hover:text-primary-600"
                  >
                    {{ app.job_posting?.title }}
                  </NuxtLink>
                  <p class="text-xs text-slate-500">{{ app.job_posting?.display_company_name }}</p>
                </div>
                <div class="flex items-center gap-2">
                  <span
                    class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-primary-50 text-primary-700"
                  >
                    {{ app.current_stage?.name || app.status }}
                  </span>
                  <NuxtLink
                    :to="`/chat?application_id=${app.id}`"
                    class="text-xs font-semibold text-slate-700 hover:underline"
                  >
                    Chat
                  </NuxtLink>
                </div>
              </div>

              <div
                v-for="iv in app.interviews || []"
                :key="iv.id"
                class="mt-2 p-3 rounded-xl bg-slate-50 text-xs flex flex-wrap items-center justify-between gap-2"
              >
                <div>
                  <strong class="capitalize"
                    >{{ iv.interview_type.replace(/_/g, ' ') }} Interview</strong
                  >
                  • {{ new Date(iv.scheduled_at).toLocaleString() }}
                  <span class="ml-1 font-semibold capitalize">({{ iv.status }})</span>
                </div>
                <div class="flex items-center gap-2">
                  <button
                    v-if="iv.status === 'scheduled'"
                    type="button"
                    @click="respondInterview(iv.id, 'accepted')"
                    class="px-2 py-1 bg-emerald-600 text-white rounded cursor-pointer"
                  >
                    Accept
                  </button>
                  <button
                    v-if="iv.status === 'scheduled'"
                    type="button"
                    @click="respondInterview(iv.id, 'declined')"
                    class="px-2 py-1 border border-slate-300 text-slate-700 rounded cursor-pointer"
                  >
                    Decline
                  </button>
                  <button
                    type="button"
                    @click="downloadInterviewIcs(iv.id)"
                    class="text-primary-600 hover:underline font-semibold cursor-pointer"
                  >
                    .ics
                  </button>
                </div>
              </div>

              <div
                v-for="off in app.offer_letters || []"
                :key="off.id"
                class="mt-2 p-3 rounded-xl bg-emerald-50 text-xs flex flex-wrap items-center justify-between gap-2"
              >
                <div>
                  <strong>Offer Letter</strong> • {{ off.currency }} {{ off.offered_ctc }}
                  <span class="ml-1 font-semibold capitalize">({{ off.status }})</span>
                </div>
                <div class="flex items-center gap-2">
                  <button
                    v-if="off.status === 'sent'"
                    type="button"
                    @click="respondOffer(off.id, 'accepted')"
                    class="px-2 py-1 bg-emerald-700 text-white rounded cursor-pointer"
                  >
                    Accept Offer
                  </button>
                  <button
                    v-if="off.status === 'sent'"
                    type="button"
                    @click="respondOffer(off.id, 'declined')"
                    class="px-2 py-1 border border-red-300 text-red-700 rounded cursor-pointer"
                  >
                    Decline
                  </button>
                  <button
                    type="button"
                    @click="downloadOfferPdf(off.id)"
                    class="text-emerald-800 hover:underline font-semibold cursor-pointer"
                  >
                    PDF
                  </button>
                </div>
              </div>
            </div>
          </div>

          <div v-if="recommendedJobsList.length > 0" class="space-y-3">
            <h3 class="text-sm font-bold text-slate-800">
              Recommended Jobs on {{ portalInfo?.companyName || 'Portal' }}
            </h3>
            <NuxtLink
              v-for="job in recommendedJobsList"
              :key="job.id"
              :to="`/jobs/${job.slug}`"
              class="block rounded-2xl border border-slate-200 bg-slate-50/70 hover:border-primary-300 p-4 transition"
            >
              <div class="flex items-center justify-between gap-2">
                <div>
                  <h4 class="font-bold text-slate-900">{{ job.title }}</h4>
                  <p class="text-xs text-slate-600">
                    {{ job.display_company_name }} • {{ job.location_text || job.work_mode }}
                  </p>
                </div>
                <span class="text-xs font-semibold text-primary-600">View →</span>
              </div>
            </NuxtLink>
          </div>

          <div v-else class="space-y-4">
            <div class="rounded-2xl bg-slate-50 p-4">
              <h3 class="text-lg font-semibold text-slate-900">Complete your profile</h3>
              <p class="mt-2 text-sm leading-6 text-slate-600">
                Upload your resume to auto-extract experience, skills, and unlock personalized
                matches.
              </p>
              <NuxtLink
                to="/employee/profile"
                class="inline-block mt-3 text-xs font-semibold text-primary-600 hover:underline"
                >Open Profile & Resume Upload →</NuxtLink
              >
            </div>
            <div class="rounded-2xl bg-sky-50 p-4">
              <h3 class="text-lg font-semibold text-slate-900">Browse all open jobs</h3>
              <p class="mt-2 text-sm leading-6 text-slate-600">
                Search open roles across {{ portalInfo?.companyName || 'this portal' }} and save
                favorites.
              </p>
              <NuxtLink
                to="/jobs"
                class="inline-block mt-3 text-xs font-semibold text-primary-600 hover:underline"
                >Explore Open Roles →</NuxtLink
              >
            </div>
          </div>
        </section>

        <section
          class="rounded-[1.75rem] border border-slate-200 bg-white p-6 shadow-lg shadow-slate-100/80"
        >
          <p class="text-sm font-semibold uppercase tracking-[0.24em] text-slate-500">
            Portal details
          </p>
          <dl class="mt-5 space-y-4 text-sm text-slate-600">
            <div>
              <dt class="font-medium text-slate-500">Employee name</dt>
              <dd class="mt-1 text-base font-semibold text-slate-900">{{ employee?.fullname }}</dd>
            </div>
            <div v-if="employee?.headline">
              <dt class="font-medium text-slate-500">Headline</dt>
              <dd class="mt-1 text-sm font-semibold text-slate-900">{{ employee.headline }}</dd>
            </div>
            <div>
              <dt class="font-medium text-slate-500">Email</dt>
              <dd class="mt-1 break-all text-base font-semibold text-slate-900">
                {{ employee?.email }}
              </dd>
            </div>
            <div>
              <dt class="font-medium text-slate-500">Mobile number</dt>
              <dd class="mt-1 text-base font-semibold text-slate-900">
                {{ employee?.mobile_number }}
              </dd>
            </div>
            <div v-if="employee?.resume_file_name">
              <dt class="font-medium text-slate-500">Resume File</dt>
              <dd class="mt-1 text-sm font-semibold text-slate-900">
                {{ employee.resume_file_name }}
              </dd>
            </div>
          </dl>

          <button
            type="button"
            class="mt-6 inline-flex w-full items-center justify-center rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-800 cursor-pointer"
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

const { getComponentPath, getThemeComponent } = useThemeConfig();
const { token, employee, dashboardStats, portalInfo, fetchDashboard, logout } = useEmployeeAuth();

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

const dashboardLayout = computed(() => {
  const path =
    getComponentPath('employee-dashboard') || 'default-theme.components.employee-dashboard';
  return (
    getThemeComponent(path) || getThemeComponent('default-theme.components.employee-dashboard')
  );
});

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
