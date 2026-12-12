<template>
  <NuxtLayout name="theme">
    <ContactSection />
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import ContactSection from '~/components/website/ContactSection.vue';

const { company } = useThemeConfig();

definePageMeta({
  layout: false,
});

useHead({
  title: computed(() => `Contact Us - ${company.value?.name || 'Job Portal'}`),
});
</script>
