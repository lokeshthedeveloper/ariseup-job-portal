<template>
  <NuxtLayout name="theme">
    <div class="py-10 bg-slate-50 min-h-[75vh]">
      <div class="container mx-auto px-4 max-w-6xl space-y-8">
        <div
          class="flex flex-wrap items-center justify-between gap-4 bg-white p-6 rounded-2xl border border-slate-200 shadow-xs"
        >
          <div class="flex items-center gap-4">
            <img
              v-if="employer?.logo_url"
              :src="employer.logo_url"
              :alt="employer.company_name || employer.fullname"
              class="w-14 h-14 rounded-xl object-cover border border-slate-200"
            />
            <div
              v-else
              class="w-14 h-14 rounded-xl bg-primary-50 text-primary-700 font-bold flex items-center justify-center text-lg"
            >
              {{ (employer?.company_name || employer?.fullname || 'EM').slice(0, 2).toUpperCase() }}
            </div>
            <div>
              <h1 class="text-2xl font-extrabold text-slate-900">
                {{ employer?.company_name || employer?.fullname || 'Employer Dashboard' }}
              </h1>
              <p class="text-sm text-slate-600">
                {{ employer?.email }} •
                <span class="capitalize font-medium text-primary-600">{{
                  (employer?.role_label || 'owner').replace(/_/g, ' ')
                }}</span>
                <span
                  v-if="employer?.is_verified"
                  class="ml-2 px-2 py-0.5 bg-emerald-50 text-emerald-700 rounded-full text-xs font-semibold"
                >
                  Verified
                </span>
              </p>
            </div>
          </div>

          <div class="flex flex-wrap gap-2">
            <NuxtLink
              v-if="canCreateJob"
              to="/employer/jobs/create"
              class="px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-xl text-sm transition"
            >
              + Post New Job
            </NuxtLink>
            <NuxtLink
              to="/employer/jobs"
              class="px-4 py-2 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 font-semibold rounded-xl text-sm transition"
            >
              My Jobs
            </NuxtLink>
            <NuxtLink
              to="/employer/candidates"
              class="px-4 py-2 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 font-semibold rounded-xl text-sm transition"
            >
              Applicants (ATS)
            </NuxtLink>
            <NuxtLink
              to="/employer/talent-search"
              class="px-4 py-2 bg-indigo-50 border border-indigo-200 hover:bg-indigo-100 text-indigo-700 font-semibold rounded-xl text-sm transition"
            >
              Resume Search &amp; Wallet
            </NuxtLink>
            <NuxtLink
              to="/chat"
              class="px-4 py-2 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 font-semibold rounded-xl text-sm transition"
            >
              Messages
            </NuxtLink>
            <NuxtLink
              v-if="!employer?.parent_employer_id"
              to="/employer/team"
              class="px-4 py-2 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 font-semibold rounded-xl text-sm transition"
            >
              Recruiter Team
            </NuxtLink>
            <NuxtLink
              to="/employer/profile"
              class="px-4 py-2 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 font-semibold rounded-xl text-sm transition"
            >
              Profile
            </NuxtLink>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
          <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs">
            <p class="text-xs font-bold uppercase text-slate-500">Total Job Postings</p>
            <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ stats?.totalJobs ?? 0 }}</p>
            <p class="text-xs text-slate-500 mt-1">
              {{ stats?.activeJobs ?? 0 }} active • {{ stats?.inactiveJobs ?? 0 }} paused
            </p>
          </div>
          <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs">
            <p class="text-xs font-bold uppercase text-slate-500">Total Applications</p>
            <p class="text-3xl font-extrabold text-primary-600 mt-2">
              {{ stats?.applications ?? 0 }}
            </p>
            <p class="text-xs text-slate-500 mt-1">Across your posted jobs</p>
          </div>
          <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs">
            <p class="text-xs font-bold uppercase text-slate-500">Total Job Views</p>
            <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ stats?.totalViews ?? 0 }}</p>
            <p class="text-xs text-slate-500 mt-1">Candidate page views</p>
          </div>
          <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs">
            <p class="text-xs font-bold uppercase text-slate-500">Profile Completeness</p>
            <p class="text-3xl font-extrabold text-emerald-600 mt-2">
              {{ stats?.profileCompletion ?? 0 }}%
            </p>
            <p class="text-xs text-slate-500 mt-1">
              {{ stats?.teamMembersCount ?? 0 }} sub-recruiters
            </p>
          </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
          <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="text-lg font-bold text-slate-900">Recent Job Postings</h2>
            <NuxtLink
              to="/employer/jobs"
              class="text-sm font-semibold text-primary-600 hover:underline"
              >View All →</NuxtLink
            >
          </div>

          <div v-if="loadingDashboard" class="p-8 text-sm text-slate-500">
            Loading workspace metrics...
          </div>
          <div v-else-if="recentJobs.length === 0" class="p-10 text-center space-y-3">
            <p class="text-base font-semibold text-slate-800">No jobs posted yet</p>
            <p class="text-sm text-slate-500">
              Create your first job opening to start receiving candidate applications.
            </p>
            <NuxtLink
              v-if="canCreateJob"
              to="/employer/jobs/create"
              class="inline-block px-5 py-2.5 bg-primary-600 text-white rounded-xl text-sm font-semibold"
            >
              Create First Job
            </NuxtLink>
          </div>

          <div v-else class="overflow-x-auto">
            <table class="min-w-full text-sm text-left border-collapse">
              <thead>
                <tr class="border-b border-slate-200 text-xs uppercase text-slate-500 bg-slate-50">
                  <th class="py-3 px-6">Title</th>
                  <th class="py-3 px-4">Type / Mode</th>
                  <th class="py-3 px-4">Views</th>
                  <th class="py-3 px-4">Status</th>
                  <th class="py-3 px-6 text-right">Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr
                  v-for="job in recentJobs"
                  :key="job.id"
                  class="border-b border-slate-100 hover:bg-slate-50"
                >
                  <td class="py-3.5 px-6 font-semibold text-slate-900">{{ job.title }}</td>
                  <td class="py-3.5 px-4 text-slate-600 capitalize">
                    {{ job.employment_type.replace(/_/g, ' ') }} • {{ job.work_mode }}
                  </td>
                  <td class="py-3.5 px-4 text-slate-600">{{ job.views_count }}</td>
                  <td class="py-3.5 px-4">
                    <span
                      class="px-2.5 py-0.5 rounded-full text-xs font-semibold capitalize"
                      :class="
                        job.status === 'active'
                          ? 'bg-emerald-50 text-emerald-700'
                          : 'bg-slate-100 text-slate-700'
                      "
                    >
                      {{ job.status }}
                    </span>
                  </td>
                  <td class="py-3.5 px-6 text-right space-x-3">
                    <NuxtLink
                      :to="`/jobs/${job.slug}`"
                      class="text-primary-600 hover:underline font-medium"
                      >Preview</NuxtLink
                    >
                    <NuxtLink
                      :to="`/employer/jobs/${job.id}/edit`"
                      class="text-slate-700 hover:underline font-medium"
                      >Edit</NuxtLink
                    >
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { usePermissions } from '~/composables/usePermissions';

const { company } = useThemeConfig();
const { employer, dashboardStats: stats, recentJobs, fetchDashboard } = useEmployerAuth();
const { can } = usePermissions();

definePageMeta({
  layout: false,
  middleware: 'employer-auth',
});

const loadingDashboard = ref(true);
const canCreateJob = computed(() => can('job_posting.create'));

onMounted(async () => {
  loadingDashboard.value = true;
  try {
    await fetchDashboard();
  } finally {
    loadingDashboard.value = false;
  }
});

useHead({
  title: computed(() => `Employer Dashboard - ${company.value?.name || 'Job Portal'}`),
});
</script>
