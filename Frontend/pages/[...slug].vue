<template>
  <NuxtLayout name="theme">
    <div class="py-16 bg-slate-50 min-h-[60vh] flex items-center justify-center">
      <div class="container mx-auto px-4 max-w-3xl text-center space-y-6">
        <div class="w-20 h-20 mx-auto bg-indigo-50 border border-indigo-100 rounded-2xl flex items-center justify-center shadow-xs">
          <svg class="w-10 h-10 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
          </svg>
        </div>
        <h1 class="text-3xl font-extrabold text-slate-900 capitalize">{{ pageTitle }}</h1>
        <p class="text-base text-slate-600 max-w-xl mx-auto leading-relaxed">
          Welcome to {{ company?.name || 'our platform' }}. Explore career opportunities and resources tailored to your needs.
        </p>
        <div class="pt-4 flex items-center justify-center gap-4">
          <NuxtLink to="/" class="px-6 py-3 bg-indigo-600 text-white font-semibold rounded-xl hover:bg-indigo-700 transition-all shadow-md">
            Back to Home
          </NuxtLink>
          <NuxtLink to="/employee/login" class="px-6 py-3 bg-white text-slate-700 font-semibold border border-slate-300 rounded-xl hover:bg-slate-50 transition-all">
            Employee Login
          </NuxtLink>
        </div>
      </div>
    </div>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed } from "vue";
const route = useRoute();
const { company } = useThemeConfig();

definePageMeta({
  layout: false,
});

const pageTitle = computed(() => {
  const path = Array.isArray(route.params.slug) ? route.params.slug.join(' ') : (route.params.slug || 'Page');
  return path.replace(/-/g, ' ');
});

useHead({
  title: computed(() => `${pageTitle.value} - ${company.value?.name || "Job Portal"}`),
});
</script>
