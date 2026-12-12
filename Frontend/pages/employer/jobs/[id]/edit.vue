<template>
  <NuxtLayout name="theme">
    <div class="py-10 bg-slate-50 min-h-[75vh]">
      <div class="container mx-auto px-4 max-w-5xl space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
          <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Edit Job Posting</h1>
            <p class="text-sm text-slate-600">
              {{ initialJob?.title || 'Update job details and screening criteria' }}
            </p>
          </div>
          <NuxtLink
            to="/employer/jobs"
            class="px-4 py-2 bg-white border border-slate-300 rounded-xl text-sm font-semibold text-slate-700 hover:bg-slate-50"
          >
            ← Back to Jobs
          </NuxtLink>
        </div>

        <div
          v-if="loadingData"
          class="bg-white rounded-2xl border border-slate-200 p-8 text-sm text-slate-500"
        >
          Loading job posting...
        </div>

        <EmployerJobForm
          v-else-if="initialJob"
          :meta="meta"
          :initial-job="initialJob"
          :submitting="submitting"
          :error-message="errorMessage"
          submit-label="Update Job Posting"
          @submit="handleUpdate"
        />

        <div
          v-else
          class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-600"
        >
          Job posting not found or you do not have permission to view it.
        </div>
      </div>
    </div>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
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
