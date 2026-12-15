<template>
  <NuxtLayout name="theme">
    <EmployerDashboardShell
      page-title="Your Job Postings"
      page-subtitle="Only job openings created under your employer account appear here."
    >
      <template #default="{ profile, cardClass, inputClass, selectClass, buttonClass }">
        <div class="flex flex-wrap items-center justify-end gap-2">
          <NuxtLink
            v-if="can('job_posting.create')"
            to="/employer/jobs/create"
            class="px-4 py-2 text-sm"
            :class="buttonClass"
          >
            + Post New Job
          </NuxtLink>
        </div>

        <form class="p-4 flex flex-wrap gap-3" :class="cardClass" @submit.prevent="loadJobs(1)">
          <input
            v-model="filters.q"
            type="text"
            placeholder="Search job title or location..."
            class="flex-1 min-w-[200px] px-4 py-2 text-sm"
            :class="inputClass"
          />
          <select v-model="filters.status" class="px-3 py-2 text-sm" :class="selectClass">
            <option value="">All Statuses</option>
            <option value="active">Active</option>
            <option value="draft">Draft</option>
            <option value="inactive">Inactive</option>
            <option value="closed">Closed</option>
          </select>
          <button type="submit" class="px-5 py-2 text-sm" :class="buttonClass">Filter</button>
        </form>

        <ThemeDataTable
          v-model:search-query="filters.q"
          title="Open Requisitions"
          subtitle="Manage active, paused, and draft postings."
          searchable
          search-placeholder="Quick filter title..."
          :loading="loading"
          :is-empty="jobs.length === 0"
          :skeleton-rows="4"
          empty-title="No job postings found"
          empty-description="Publish your first job to start attracting candidates."
          :empty-action-label="can('job_posting.create') ? 'Post a Job' : ''"
          :empty-action-to="can('job_posting.create') ? '/employer/jobs/create' : ''"
        >
          <template #toolbarActions>
            <button
              type="button"
              class="px-3 py-1.5 text-xs"
              :class="profile.outlineBtnClass"
              @click="loadJobs(1)"
            >
              Refresh
            </button>
          </template>
          <template #head>
            <th class="py-3 px-6">Title &amp; Location</th>
            <th class="py-3 px-4">Type / Mode</th>
            <th class="py-3 px-4">Views / Apps</th>
            <th class="py-3 px-4">Status</th>
            <th class="py-3 px-6 text-right">Actions</th>
          </template>

          <tr v-for="job in jobs" :key="job.id" :class="profile.tableRowClass">
            <td class="py-4 px-6">
              <div class="font-bold" :class="profile.headingClass">{{ job.title }}</div>
              <div class="text-xs" :class="profile.mutedTextClass">
                {{ job.location_text || job.city?.name || 'Remote / Unspecified' }} &bull;
                {{ job.vacancies }} vacancy(s)
              </div>
            </td>
            <td class="py-4 px-4 capitalize" :class="profile.bodyTextClass">
              {{ job.employment_type.replace(/_/g, ' ') }} &bull; {{ job.work_mode }}
            </td>
            <td class="py-4 px-4 tabular-nums" :class="profile.bodyTextClass">
              {{ job.views_count }} views &bull; {{ job.applications_count }} apps
            </td>
            <td class="py-4 px-4">
              <ThemeStatusBadge
                :label="job.status"
                :tone="
                  job.status === 'active'
                    ? 'success'
                    : job.status === 'closed'
                      ? 'danger'
                      : 'neutral'
                "
                dot
              />
            </td>
            <td class="py-4 px-6 text-right space-x-3 whitespace-nowrap text-xs font-semibold">
              <NuxtLink
                :to="`/jobs/${job.slug}`"
                class="hover:underline"
                :class="profile.isDark ? 'text-primary-400' : 'text-primary-600'"
              >
                View
              </NuxtLink>
              <NuxtLink
                v-if="can('job_posting.edit')"
                :to="`/employer/jobs/${job.id}/edit`"
                class="hover:underline"
                :class="profile.bodyTextClass"
              >
                Edit
              </NuxtLink>
              <button
                v-if="can('job_posting.edit')"
                type="button"
                class="hover:underline cursor-pointer"
                :class="profile.isDark ? 'text-amber-300' : 'text-amber-600'"
                @click="toggleStatus(job.id)"
              >
                {{ job.status === 'active' ? 'Pause' : 'Activate' }}
              </button>
              <button
                v-if="can('job_posting.delete')"
                type="button"
                class="hover:underline cursor-pointer"
                :class="profile.isDark ? 'text-rose-400' : 'text-rose-600'"
                @click="deleteJob(job.id)"
              >
                Delete
              </button>
            </td>
          </tr>
        </ThemeDataTable>
      </template>
    </EmployerDashboardShell>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import ThemeDataTable from '~/components/ui/ThemeDataTable.vue';
import ThemeStatusBadge from '~/components/ui/ThemeStatusBadge.vue';
import EmployerDashboardShell from '~/components/website/EmployerDashboardShell.vue';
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
