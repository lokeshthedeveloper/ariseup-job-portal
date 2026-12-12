<template>
  <NuxtLayout name="theme">
    <EmployerDashboardShell
      page-title="Create Job Posting"
      :page-subtitle="`Publish a new opening on ${company?.name || 'the portal'}.`"
    >
      <div class="space-y-6">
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
    </EmployerDashboardShell>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import EmployerDashboardShell from '~/components/website/EmployerDashboardShell.vue';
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
