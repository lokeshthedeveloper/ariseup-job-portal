<template>
  <NuxtLayout name="theme">
    <div class="py-14 bg-slate-50 min-h-[65vh]">
      <div class="container mx-auto px-4 max-w-6xl space-y-8">
        <div class="text-center max-w-2xl mx-auto space-y-2">
          <h1 class="text-4xl font-extrabold text-slate-900">Hiring Companies</h1>
          <p class="text-slate-600">
            Verified employers and client partners actively hiring on
            {{ company?.name || 'this portal' }}.
          </p>
        </div>

        <div v-if="pending" class="grid grid-cols-1 md:grid-cols-3 gap-6">
          <div
            v-for="i in 6"
            :key="i"
            class="bg-white rounded-2xl border border-slate-200 p-6 animate-pulse space-y-3"
          >
            <div class="h-12 w-12 bg-slate-200 rounded-xl"></div>
            <div class="h-5 bg-slate-200 rounded w-2/3"></div>
            <div class="h-4 bg-slate-200 rounded w-full"></div>
          </div>
        </div>

        <div
          v-else-if="employers.length === 0"
          class="bg-white rounded-2xl border border-slate-200 p-12 text-center space-y-3"
        >
          <h2 class="text-xl font-bold text-slate-900">No active employers listed yet</h2>
          <p class="text-sm text-slate-600">
            Are you hiring? Register your company to feature openings here.
          </p>
          <NuxtLink
            to="/employer/register"
            class="inline-block mt-2 px-5 py-2.5 bg-primary-600 text-white rounded-xl text-sm font-semibold"
          >
            Register Employer Account
          </NuxtLink>
        </div>

        <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          <div
            v-for="emp in employers"
            :key="emp.id"
            class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs flex flex-col justify-between space-y-4"
          >
            <div class="space-y-3">
              <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3">
                  <img
                    v-if="emp.logo_url"
                    :src="emp.logo_url"
                    :alt="emp.company_name"
                    class="w-12 h-12 rounded-xl object-cover border border-slate-200"
                  />
                  <div
                    v-else
                    class="w-12 h-12 rounded-xl bg-primary-50 text-primary-700 font-bold flex items-center justify-center"
                  >
                    {{ emp.company_name.slice(0, 2).toUpperCase() }}
                  </div>
                  <div>
                    <h2 class="font-bold text-slate-900">{{ emp.company_name }}</h2>
                    <p class="text-xs text-slate-500">
                      {{ emp.industry?.name || emp.company_type }}
                    </p>
                  </div>
                </div>
                <span
                  v-if="emp.is_verified"
                  class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-xs font-semibold"
                >
                  Verified
                </span>
              </div>

              <p v-if="emp.description" class="text-sm text-slate-600 line-clamp-3">
                {{ emp.description }}
              </p>
              <p v-if="emp.location" class="text-xs text-slate-500">Location: {{ emp.location }}</p>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
              <span class="text-xs font-semibold text-slate-600">
                {{ emp.active_jobs_count }} Open Job(s)
              </span>
              <NuxtLink
                :to="`/jobs?employer_id=${emp.id}`"
                class="text-sm font-semibold text-primary-600 hover:underline"
              >
                View Jobs →
              </NuxtLink>
            </div>
          </div>
        </div>
      </div>
    </div>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { getCurrentHostname, portalFetch } from '~/utils/api';

const { company } = useThemeConfig();

definePageMeta({
  layout: false,
});

const hostname = getCurrentHostname();
const { data: companiesData, pending } = await useAsyncData(
  `portal-companies-${hostname}`,
  async () => {
    try {
      const res = await portalFetch<any>('/api/portal/companies');
      return res?.data?.data || [];
    } catch {
      return [];
    }
  },
);

const employers = computed(() => companiesData.value || []);

useHead({
  title: computed(() => `Companies Hiring - ${company.value?.name || 'Job Portal'}`),
});
</script>
