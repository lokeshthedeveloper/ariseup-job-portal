<template>
  <PortalPublicCandidateProfile :slug="username" />
</template>

<script setup lang="ts">
import { computed } from 'vue';

const route = useRoute();
definePageMeta({ layout: false });

const username = computed(() => String(route.params.username || ''));
</script>
