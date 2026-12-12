<template>
  <NuxtLink to="/" class="inline-flex items-center gap-3 focus:outline-none">
    <img v-if="companyLogoUrl" :src="companyLogoUrl" :alt="brandLabel" :class="logoClass" />
    <div v-else :class="badgeClass">
      <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path
          stroke-linecap="round"
          stroke-linejoin="round"
          stroke-width="2"
          d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"
        />
      </svg>
    </div>
    <span :class="titleClass">{{ brandLabel }}</span>
  </NuxtLink>
</template>

<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps({
  headingText: {
    type: String,
    default: '',
  },
  logoClass: {
    type: String,
    default: 'h-10 w-auto object-contain rounded',
  },
  badgeClass: {
    type: String,
    default: 'w-10 h-10 bg-primary-600 rounded-lg flex items-center justify-center shrink-0',
  },
  titleClass: {
    type: String,
    default: 'text-xl font-bold text-gray-900',
  },
});

const { companyName, companyLogoUrl } = usePortalNavigation();

const brandLabel = computed(() => {
  if (props.headingText && props.headingText !== 'Company Portal') {
    return props.headingText;
  }
  return companyName.value;
});
</script>
