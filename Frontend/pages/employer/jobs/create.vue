<template>
  <NuxtLayout name="theme">
    <div class="py-10 bg-slate-50 min-h-[75vh]">
      <div class="container mx-auto px-4 max-w-5xl space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
          <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Create Job Posting</h1>
            <p class="text-sm text-slate-600">
              Publish a new opening on {{ company?.name || 'the portal' }}.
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
          v-if="loadingMeta"
          class="bg-white rounded-2xl border border-slate-200 p-8 text-sm text-slate-500"
        >
          Loading job form options...
        </div>

        <EmployerJobForm
          v-else
          :meta="meta"
          :submitting="submitting"
          :error-message="errorMessage"
          submit-label="Publish Job Posting"
          @submit="handleCreate"
        />
      </div>
    </div>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { portalFetch } from '~/utils/api';

const { company } = useThemeConfig();
const { token } = useEmployerAuth();

definePageMeta({
  layout: false,
  middleware: ['employer-auth', 'permission'],
  requiredFeature: 'job_posting',
});

const meta = ref<Record<string, any>>({});
const loadingMeta = ref(true);
const submitting = ref(false);
const errorMessage = ref<string | null>(null);

const handleCreate = async (payload: Record<string, any>) => {
  submitting.value = true;
  errorMessage.value = null;
  try {
    await portalFetch('/api/employer/jobs', {
      method: 'POST',
      token: token.value,
      body: payload,
    });
    await navigateTo('/employer/jobs');
  } catch (err: any) {
    errorMessage.value =
      err?.data?.message || 'Unable to publish job. Please review highlighted inputs.';
  } finally {
    submitting.value = false;
  }
};

onMounted(async () => {
  loadingMeta.value = true;
  try {
    const res = await portalFetch<any>('/api/employer/jobs/meta', { token: token.value });
    meta.value = res?.data || {};
  } finally {
    loadingMeta.value = false;
  }
});

useHead({
  title: computed(() => `Create Job - ${company.value?.name || 'Job Portal'}`),
});
</script>
