<template>
  <NuxtLayout name="theme">
    <ResumeServicesSection />
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import ResumeServicesSection from '~/components/website/ResumeServicesSection.vue';

const { company } = useThemeConfig();

definePageMeta({
  layout: false,
});

useHead({
  title: computed(() => `Resume Services - ${company.value?.name || 'Job Portal'}`),
});
</script>
