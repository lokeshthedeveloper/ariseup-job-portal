<template>
  <NuxtLayout name="theme">
    <CompanyListingsSection />
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import CompanyListingsSection from '~/components/website/CompanyListingsSection.vue';

const { company } = useThemeConfig();

definePageMeta({
  layout: false,
});

useHead({
  title: computed(() => `Companies Hiring - ${company.value?.name || 'Job Portal'}`),
});
</script>
