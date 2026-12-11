<template>
  <PortalPublicCandidateProfile :slug="slug" />
</template>

<script setup lang="ts">
import { computed } from 'vue';

const route = useRoute();
definePageMeta({ layout: false });

const slug = computed(() => String(route.params.slug || ''));
</script>
