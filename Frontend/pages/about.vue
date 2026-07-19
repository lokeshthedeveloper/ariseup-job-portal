<template>
  <NuxtLayout name="theme">
    <div class="py-16 bg-slate-50 min-h-[60vh]">
      <div class="container mx-auto px-4 max-w-4xl space-y-8">
        <div class="text-center space-y-3">
          <h1 class="text-4xl font-extrabold text-slate-900">About {{ company?.name || 'Us' }}</h1>
          <p class="text-lg text-slate-600 max-w-2xl mx-auto">
            Empowering job seekers and top companies to connect effortlessly.
          </p>
        </div>

        <div class="bg-white p-8 rounded-2xl border border-slate-200 shadow-sm space-y-6">
          <h2 class="text-2xl font-bold text-slate-800">Our Mission</h2>
          <p class="text-slate-600 leading-relaxed">
            We provide a transparent, fast, and modern job portal experience tailored for candidates and top hiring partners worldwide.
          </p>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 pt-4 border-t border-slate-100">
            <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 text-center">
              <span class="block text-3xl font-extrabold text-indigo-600">10k+</span>
              <span class="text-sm font-medium text-slate-600">Active Jobs</span>
            </div>
            <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 text-center">
              <span class="block text-3xl font-extrabold text-indigo-600">500+</span>
              <span class="text-sm font-medium text-slate-600">Verified Employers</span>
            </div>
            <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 text-center">
              <span class="block text-3xl font-extrabold text-indigo-600">98%</span>
              <span class="text-sm font-medium text-slate-600">Satisfaction</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed } from "vue";
const { company } = useThemeConfig();

definePageMeta({
  layout: false,
});

useHead({
  title: computed(() => `About Us - ${company.value?.name || "Job Portal"}`),
});
</script>
