<template>
  <NuxtLayout name="theme">
    <JobDetailsSection :job="job" :pending="pending" />
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { setResponseStatus } from 'h3';
import JobDetailsSection from '~/components/website/JobDetailsSection.vue';
import { getCurrentHostname, portalFetch } from '~/utils/api';

const route = useRoute();
const { company } = useThemeConfig();

definePageMeta({
  layout: false,
});

const slug = computed(() => String(route.params.slug || ''));
const hostname = getCurrentHostname();

const { data: job, pending } = await useAsyncData(
  () => `portal-job-${hostname}-${slug.value}`,
  async () => {
    try {
      const res = await portalFetch<any>(`/api/portal/jobs/${encodeURIComponent(slug.value)}`);
      return res?.data || null;
    } catch {
      return null;
    }
  },
  { watch: [slug] },
);

if (import.meta.server && !job.value) {
  const event = useRequestEvent();
  if (event) {
    setResponseStatus(event, 404);
  }
}

useHead({
  title: computed(() =>
    job.value
      ? `${job.value.title} at ${job.value.display_company_name} - ${company.value?.name || 'Job Portal'}`
      : `Job Not Found - ${company.value?.name || 'Job Portal'}`,
  ),
});
</script>
