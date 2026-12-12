<template>
  <NuxtLayout name="theme">
    <AboutSection />
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import AboutSection from '~/components/website/AboutSection.vue';

const { company } = useThemeConfig();

definePageMeta({
  layout: false,
});

useHead({
  title: computed(() => `About Us - ${company.value?.name || 'Job Portal'}`),
});
</script>
