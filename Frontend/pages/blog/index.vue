<template>
  <NuxtLayout name="theme">
    <BlogSection />
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import BlogSection from '~/components/website/BlogSection.vue';

const { company } = useThemeConfig();

definePageMeta({
  layout: false,
});

useHead({
  title: computed(() => `Blog - ${company.value?.name || 'Job Portal'}`),
});
</script>
