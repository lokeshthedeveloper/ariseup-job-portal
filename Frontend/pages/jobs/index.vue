<template>
  <NuxtLayout name="theme">
    <JobsListingSection mode="directory" />
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import JobsListingSection from '~/components/website/JobsListingSection.vue';

const { company } = useThemeConfig();

definePageMeta({
  layout: false,
});

useHead({
  title: computed(() => `Browse Jobs - ${company.value?.name || 'Job Portal'}`),
});
</script>
