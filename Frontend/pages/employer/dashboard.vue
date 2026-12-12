<template>
  <NuxtLayout name="theme">
    <EmployerDashboardShell>
      <template #default="{ profile, cardClass, buttonClass }">
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
          <div class="p-6" :class="cardClass">
            <p class="text-xs font-bold uppercase" :class="profile.mutedTextClass">
              Total Job Postings
            </p>
            <p class="text-3xl font-extrabold mt-2" :class="profile.headingClass">
              {{ stats?.totalJobs ?? 0 }}
            </p>
            <p class="text-xs mt-1" :class="profile.mutedTextClass">
              {{ stats?.activeJobs ?? 0 }} active &bull; {{ stats?.inactiveJobs ?? 0 }} paused
            </p>
          </div>
          <div class="p-6" :class="cardClass">
            <p class="text-xs font-bold uppercase" :class="profile.mutedTextClass">
              Total Applications
            </p>
            <p class="text-3xl font-extrabold text-primary-600 mt-2">
              {{ stats?.applications ?? 0 }}
            </p>
            <p class="text-xs mt-1" :class="profile.mutedTextClass">Across your posted jobs</p>
          </div>
          <div class="p-6" :class="cardClass">
            <p class="text-xs font-bold uppercase" :class="profile.mutedTextClass">
              Total Job Views
            </p>
            <p class="text-3xl font-extrabold mt-2" :class="profile.headingClass">
              {{ stats?.totalViews ?? 0 }}
            </p>
            <p class="text-xs mt-1" :class="profile.mutedTextClass">Candidate page views</p>
          </div>
          <div class="p-6" :class="cardClass">
            <p class="text-xs font-bold uppercase" :class="profile.mutedTextClass">
              Profile Completeness
            </p>
            <p class="text-3xl font-extrabold text-emerald-600 mt-2">
              {{ stats?.profileCompletion ?? 0 }}%
            </p>
            <p class="text-xs mt-1" :class="profile.mutedTextClass">
              {{ stats?.teamMembersCount ?? 0 }} sub-recruiters
            </p>
          </div>
        </div>

        <div class="overflow-hidden" :class="cardClass">
          <div
            class="px-6 py-4 border-b flex items-center justify-between"
            :class="profile.dividerClass"
          >
            <h2 class="text-lg" :class="profile.headingClass">Recent Job Postings</h2>
            <NuxtLink
              to="/employer/jobs"
              class="text-sm font-semibold text-primary-600 hover:underline"
            >
              View All &rarr;
            </NuxtLink>
          </div>

          <div v-if="loadingDashboard" class="p-8 text-sm" :class="profile.mutedTextClass">
            Loading workspace metrics...
          </div>
          <div v-else-if="recentJobs.length === 0" class="p-10 text-center space-y-3">
            <p class="text-base font-semibold" :class="profile.headingClass">No jobs posted yet</p>
            <p class="text-sm" :class="profile.mutedTextClass">
              Create your first job opening to start receiving candidate applications.
            </p>
            <NuxtLink
              v-if="canCreateJob"
              to="/employer/jobs/create"
              class="inline-block px-5 py-2.5 text-sm"
              :class="buttonClass"
            >
              Create First Job
            </NuxtLink>
          </div>

          <div v-else class="overflow-x-auto">
            <table class="min-w-full text-sm text-left border-collapse">
              <thead>
                <tr
                  class="border-b text-xs uppercase"
                  :class="[profile.dividerClass, profile.mutedTextClass]"
                >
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
                  class="border-b transition"
                  :class="profile.dividerClass"
                >
                  <td class="py-3.5 px-6 font-semibold" :class="profile.headingClass">
                    {{ job.title }}
                  </td>
                  <td class="py-3.5 px-4 capitalize" :class="profile.bodyTextClass">
                    {{ job.employment_type.replace(/_/g, ' ') }} &bull; {{ job.work_mode }}
                  </td>
                  <td class="py-3.5 px-4" :class="profile.bodyTextClass">{{ job.views_count }}</td>
                  <td class="py-3.5 px-4">
                    <span
                      class="px-2.5 py-0.5 text-xs font-semibold capitalize"
                      :class="profile.badgeClass"
                    >
                      {{ job.status }}
                    </span>
                  </td>
                  <td class="py-3.5 px-6 text-right space-x-3">
                    <NuxtLink
                      :to="`/jobs/${job.slug}`"
                      class="text-primary-600 hover:underline font-medium"
                    >
                      Preview
                    </NuxtLink>
                    <NuxtLink
                      :to="`/employer/jobs/${job.id}/edit`"
                      class="hover:underline font-medium"
                      :class="profile.bodyTextClass"
                    >
                      Edit
                    </NuxtLink>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </template>
    </EmployerDashboardShell>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import EmployerDashboardShell from '~/components/website/EmployerDashboardShell.vue';
import { usePermissions } from '~/composables/usePermissions';

const { company } = useThemeConfig();
const { dashboardStats: stats, recentJobs, fetchDashboard } = useEmployerAuth();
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
