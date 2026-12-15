<template>
  <NuxtLayout name="theme">
    <EmployerDashboardShell
      page-title="Edit Job Posting"
      :page-subtitle="initialJob?.title || 'Update job details and screening criteria'"
    >
      <div class="space-y-6">
        <ThemeSkeleton v-if="loadingData" variant="form" :count="6" />

        <EmployerJobForm
          v-else-if="initialJob"
          :meta="meta"
          :initial-job="initialJob"
          :submitting="submitting"
          :error-message="errorMessage"
          submit-label="Update Job Posting"
          @submit="handleUpdate"
        />

        <ThemeEmptyState
          v-else
          title="Job posting not found"
          description="This job posting was not found or you do not have permission to view it."
          action-label="Back to My Jobs"
          action-to="/employer/jobs"
        />
      </div>
    </EmployerDashboardShell>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import ThemeSkeleton from '~/components/ui/ThemeSkeleton.vue';
import EmployerDashboardShell from '~/components/website/EmployerDashboardShell.vue';
import ThemeEmptyState from '~/components/website/shared/ThemeEmptyState.vue';
import { portalFetch } from '~/utils/api';

const route = useRoute();
const { company } = useThemeConfig();
const { token } = useEmployerAuth();

definePageMeta({
  layout: false,
  middleware: 'employer-auth',
});

const jobId = computed(() => String(route.params.id));
const meta = ref<Record<string, any>>({});
const initialJob = ref<Record<string, any> | null>(null);
const loadingData = ref(true);
const submitting = ref(false);
const errorMessage = ref<string | null>(null);

const handleUpdate = async (payload: Record<string, any>) => {
  submitting.value = true;
  errorMessage.value = null;
  try {
    await portalFetch(`/api/employer/jobs/${jobId.value}`, {
      method: 'PUT',
      token: token.value,
      body: payload,
    });
    await navigateTo('/employer/jobs');
  } catch (err: any) {
    errorMessage.value = err?.data?.message || 'Unable to update job posting.';
  } finally {
    submitting.value = false;
  }
};

onMounted(async () => {
  loadingData.value = true;
  try {
    const [metaRes, jobRes] = await Promise.all([
      portalFetch<any>('/api/employer/jobs/meta', { token: token.value }),
      portalFetch<any>(`/api/employer/jobs/${jobId.value}`, { token: token.value }),
    ]);
    meta.value = metaRes?.data || {};
    initialJob.value = jobRes?.data || null;
  } catch {
    initialJob.value = null;
  } finally {
    loadingData.value = false;
  }
});

useHead({
  title: computed(() => `Edit Job - ${company.value?.name || 'Job Portal'}`),
});
</script>
