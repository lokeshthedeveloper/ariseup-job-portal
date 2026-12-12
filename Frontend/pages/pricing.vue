<template>
  <NuxtLayout name="theme">
    <PricingSection />
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import PricingSection from '~/components/website/PricingSection.vue';

const { company } = useThemeConfig();

definePageMeta({
  layout: false,
});

useHead({
  title: computed(() => `Pricing - ${company.value?.name || 'Job Portal'}`),
});
</script>
