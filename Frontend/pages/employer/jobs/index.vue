<template>
  <NuxtLayout name="theme">
    <div class="py-10 bg-slate-50 min-h-[75vh]">
      <div class="container mx-auto px-4 max-w-6xl space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
          <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Your Job Postings</h1>
            <p class="text-sm text-slate-600">
              Only job openings created under your employer account appear here.
            </p>
          </div>
          <div class="flex gap-2">
            <NuxtLink
              to="/employer/dashboard"
              class="px-4 py-2 bg-white border border-slate-300 rounded-xl text-sm font-semibold text-slate-700 hover:bg-slate-50"
            >
              Dashboard
            </NuxtLink>
            <NuxtLink
              v-if="can('job_posting.create')"
              to="/employer/jobs/create"
              class="px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-xl text-sm transition"
            >
              + Post New Job
            </NuxtLink>
          </div>
        </div>

        <form
          @submit.prevent="loadJobs(1)"
          class="bg-white p-4 rounded-2xl border border-slate-200 flex flex-wrap gap-3 shadow-xs"
        >
          <input
            v-model="filters.q"
            type="text"
            placeholder="Search job title or location..."
            class="flex-1 min-w-[200px] px-4 py-2 border border-slate-300 rounded-xl text-sm"
          />
          <select
            v-model="filters.status"
            class="px-3 py-2 border border-slate-300 rounded-xl text-sm bg-white"
          >
            <option value="">All Statuses</option>
            <option value="active">Active</option>
            <option value="draft">Draft</option>
            <option value="inactive">Inactive</option>
            <option value="closed">Closed</option>
          </select>
          <button
            type="submit"
            class="px-5 py-2 bg-slate-900 text-white font-semibold rounded-xl text-sm cursor-pointer"
          >
            Filter
          </button>
        </form>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
          <div v-if="loading" class="p-8 text-sm text-slate-500">Loading your job postings...</div>
          <div v-else-if="jobs.length === 0" class="p-12 text-center space-y-3">
            <p class="text-lg font-bold text-slate-900">No job postings found</p>
            <p class="text-sm text-slate-500">
              Publish your first job to start attracting candidates.
            </p>
            <NuxtLink
              v-if="can('job_posting.create')"
              to="/employer/jobs/create"
              class="inline-block px-5 py-2.5 bg-primary-600 text-white rounded-xl text-sm font-semibold"
            >
              Post a Job
            </NuxtLink>
          </div>

          <div v-else class="overflow-x-auto">
            <table class="min-w-full text-sm text-left border-collapse">
              <thead>
                <tr class="border-b border-slate-200 text-xs uppercase text-slate-500 bg-slate-50">
                  <th class="py-3 px-6">Title & Location</th>
                  <th class="py-3 px-4">Type / Mode</th>
                  <th class="py-3 px-4">Views / Apps</th>
                  <th class="py-3 px-4">Status</th>
                  <th class="py-3 px-6 text-right">Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr
                  v-for="job in jobs"
                  :key="job.id"
                  class="border-b border-slate-100 hover:bg-slate-50"
                >
                  <td class="py-4 px-6">
                    <div class="font-bold text-slate-900">{{ job.title }}</div>
                    <div class="text-xs text-slate-500">
                      {{ job.location_text || job.city?.name || 'Remote / Unspecified' }} •
                      {{ job.vacancies }} vacancy(s)
                    </div>
                  </td>
                  <td class="py-4 px-4 capitalize text-slate-700">
                    {{ job.employment_type.replace(/_/g, ' ') }} • {{ job.work_mode }}
                  </td>
                  <td class="py-4 px-4 text-slate-600">
                    {{ job.views_count }} views • {{ job.applications_count }} apps
                  </td>
                  <td class="py-4 px-4">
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
                  <td class="py-4 px-6 text-right space-x-3 whitespace-nowrap">
                    <NuxtLink
                      :to="`/jobs/${job.slug}`"
                      class="text-primary-600 hover:underline font-medium"
                      >View</NuxtLink
                    >
                    <NuxtLink
                      v-if="can('job_posting.edit')"
                      :to="`/employer/jobs/${job.id}/edit`"
                      class="text-slate-700 hover:underline font-medium"
                      >Edit</NuxtLink
                    >
                    <button
                      v-if="can('job_posting.edit')"
                      type="button"
                      @click="toggleStatus(job.id)"
                      class="text-amber-600 hover:underline font-medium cursor-pointer"
                    >
                      {{ job.status === 'active' ? 'Pause' : 'Activate' }}
                    </button>
                    <button
                      v-if="can('job_posting.delete')"
                      type="button"
                      @click="deleteJob(job.id)"
                      class="text-red-600 hover:underline font-medium cursor-pointer"
                    >
                      Delete
                    </button>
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
import { computed, onMounted, reactive, ref } from 'vue';
import { usePermissions } from '~/composables/usePermissions';
import { portalFetch } from '~/utils/api';

const { company } = useThemeConfig();
const { token } = useEmployerAuth();
const { can } = usePermissions();

definePageMeta({
  layout: false,
  middleware: 'employer-auth',
});

const jobs = ref<Array<Record<string, any>>>([]);
const loading = ref(true);
const filters = reactive({
  q: '',
  status: '',
});

const loadJobs = async (page = 1) => {
  loading.value = true;
  try {
    const res = await portalFetch<any>('/api/employer/jobs', {
      token: token.value,
      query: {
        page,
        ...(filters.q ? { q: filters.q } : {}),
        ...(filters.status ? { status: filters.status } : {}),
      },
    });
    jobs.value = res?.data?.data || [];
  } finally {
    loading.value = false;
  }
};

const toggleStatus = async (id: number) => {
  await portalFetch(`/api/employer/jobs/${id}/toggle-status`, {
    method: 'PATCH',
    token: token.value,
  });
  await loadJobs();
};

const deleteJob = async (id: number) => {
  await portalFetch(`/api/employer/jobs/${id}`, {
    method: 'DELETE',
    token: token.value,
  });
  await loadJobs();
};

onMounted(() => loadJobs(1));

useHead({
  title: computed(() => `Employer Jobs - ${company.value?.name || 'Job Portal'}`),
});
</script>
