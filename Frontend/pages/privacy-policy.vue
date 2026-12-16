<template>
  <NuxtLayout name="theme">
    <PortalPrivacyPolicyContent />
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import PortalPrivacyPolicyContent from '~/components/portal/PortalPrivacyPolicyContent.vue';

const { company } = useThemeConfig();

definePageMeta({
  layout: false,
});

useHead({
  title: computed(() => `Privacy Policy - ${company.value?.name || 'Job Portal'}`),
});
</script>
