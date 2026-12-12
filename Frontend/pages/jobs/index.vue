<template>
  <NuxtLayout name="theme">
    <div class="py-12 bg-slate-50 min-h-[75vh]">
      <div class="container mx-auto px-4 max-w-6xl space-y-8">
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs space-y-4">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
              <h1 class="text-3xl font-extrabold text-slate-900">Browse Open Jobs</h1>
              <p class="text-sm text-slate-600">
                Opportunities published on {{ company?.name || 'this portal' }}.
              </p>
            </div>
            <span class="text-xs font-semibold text-slate-500">{{ total }} active opening(s)</span>
          </div>

          <form @submit.prevent="applyFilters(1)" class="grid grid-cols-1 md:grid-cols-12 gap-3">
            <input
              v-model="filters.q"
              type="text"
              placeholder="Job title, skills, or company..."
              class="md:col-span-4 px-4 py-2.5 border border-slate-300 rounded-xl text-sm"
            />
            <input
              v-model="filters.l"
              type="text"
              placeholder="City, state, or remote..."
              class="md:col-span-3 px-4 py-2.5 border border-slate-300 rounded-xl text-sm"
            />
            <select
              v-model="filters.employment_type"
              class="md:col-span-2 px-3 py-2.5 border border-slate-300 rounded-xl text-sm bg-white"
            >
              <option value="">All Types</option>
              <option v-for="et in facets.employment_types" :key="et" :value="et">
                {{ formatLabel(et) }}
              </option>
            </select>
            <select
              v-model="filters.work_mode"
              class="md:col-span-2 px-3 py-2.5 border border-slate-300 rounded-xl text-sm bg-white"
            >
              <option value="">Any Mode</option>
              <option v-for="wm in facets.work_modes" :key="wm" :value="wm">
                {{ formatLabel(wm) }}
              </option>
            </select>
            <button
              type="submit"
              class="md:col-span-1 py-2.5 bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-xl text-sm cursor-pointer"
            >
              Find
            </button>
          </form>

          <div class="flex flex-wrap items-center gap-3 pt-1 text-xs">
            <select
              v-model="filters.industry_id"
              @change="applyFilters(1)"
              class="px-3 py-1.5 border border-slate-300 rounded-lg bg-white text-slate-700"
            >
              <option value="">All Industries</option>
              <option v-for="ind in facets.industries" :key="ind.id" :value="String(ind.id)">
                {{ ind.name }}
              </option>
            </select>
            <select
              v-model="filters.sort"
              @change="applyFilters(1)"
              class="px-3 py-1.5 border border-slate-300 rounded-lg bg-white text-slate-700"
            >
              <option value="featured">Recommended / Featured</option>
              <option value="latest">Newest First</option>
              <option value="salary_high">Highest Salary</option>
            </select>
            <button
              v-if="hasActiveFilters"
              type="button"
              @click="resetFilters"
              class="text-primary-600 hover:underline font-semibold cursor-pointer"
            >
              Reset Filters
            </button>
          </div>
        </div>

        <div v-if="pending" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          <div
            v-for="i in 6"
            :key="i"
            class="bg-white p-6 rounded-2xl border border-slate-200 animate-pulse space-y-3"
          >
            <div class="h-5 bg-slate-200 rounded w-3/4"></div>
            <div class="h-4 bg-slate-200 rounded w-1/2"></div>
            <div class="h-4 bg-slate-200 rounded w-full"></div>
          </div>
        </div>

        <div
          v-else-if="jobs.length === 0"
          class="bg-white p-12 rounded-2xl border border-slate-200 text-center space-y-3"
        >
          <h2 class="text-xl font-bold text-slate-900">No matching open jobs found</h2>
          <p class="text-sm text-slate-600">
            Try clearing search filters or check back soon for new openings.
          </p>
          <button
            v-if="hasActiveFilters"
            type="button"
            @click="resetFilters"
            class="px-5 py-2.5 bg-primary-600 text-white rounded-xl text-sm font-semibold cursor-pointer"
          >
            View All Openings
          </button>
        </div>

        <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          <NuxtLink
            v-for="job in jobs"
            :key="job.id"
            :to="`/jobs/${job.slug}`"
            class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs hover:shadow-md hover:border-primary-300 transition flex flex-col justify-between space-y-5 group"
          >
            <div class="space-y-3">
              <div class="flex items-start justify-between gap-2">
                <div class="flex items-center gap-3">
                  <img
                    v-if="job.employer?.logo_url"
                    :src="job.employer.logo_url"
                    :alt="job.display_company_name"
                    class="w-11 h-11 rounded-xl object-cover border border-slate-200"
                  />
                  <div
                    v-else
                    class="w-11 h-11 rounded-xl bg-primary-50 text-primary-700 font-bold flex items-center justify-center text-sm shrink-0"
                  >
                    {{ (job.display_company_name || 'JB').slice(0, 2).toUpperCase() }}
                  </div>
                  <div>
                    <p class="text-xs font-semibold text-slate-500">
                      {{ job.display_company_name }}
                    </p>
                    <h2
                      class="text-lg font-bold text-slate-900 group-hover:text-primary-600 transition line-clamp-2"
                    >
                      {{ job.title }}
                    </h2>
                  </div>
                </div>
                <span
                  v-if="job.is_shared_network"
                  class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[11px] font-bold shrink-0"
                >
                  Partner Network
                </span>
                <span
                  v-if="job.is_urgent"
                  class="px-2 py-0.5 rounded-full bg-red-50 text-red-700 text-[11px] font-bold shrink-0"
                >
                  Urgent
                </span>
                <span
                  v-else-if="job.is_featured"
                  class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 text-[11px] font-bold shrink-0"
                >
                  Featured
                </span>
              </div>

              <div class="flex flex-wrap gap-1.5 text-xs">
                <span
                  class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 font-medium capitalize"
                >
                  {{ job.employment_type.replace(/_/g, ' ') }}
                </span>
                <span
                  class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 font-medium capitalize"
                >
                  {{ job.work_mode }}
                </span>
                <span
                  v-if="job.location_text || job.city?.name"
                  class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 font-medium"
                >
                  {{ job.location_text || job.city?.name }}
                </span>
              </div>

              <div v-if="job.skills && job.skills.length > 0" class="flex flex-wrap gap-1">
                <span
                  v-for="sk in job.skills.slice(0, 4)"
                  :key="sk.id"
                  class="px-2 py-0.5 rounded-md bg-primary-50 text-primary-700 text-[11px] font-medium"
                >
                  {{ sk.name }}
                </span>
              </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-between text-xs">
              <span class="font-bold text-slate-900">
                <template v-if="job.hide_salary">Salary Disclosed in Interview</template>
                <template v-else-if="job.salary_min || job.salary_max">
                  {{ job.currency }} {{ job.salary_min || 0 }} - {{ job.salary_max || '' }} /
                  {{ job.salary_type }}
                </template>
                <template v-else>Compensation Discussable</template>
              </span>
              <span class="text-primary-600 font-semibold">View Role →</span>
            </div>
          </NuxtLink>
        </div>

        <div v-if="lastPage > 1" class="flex justify-center items-center gap-3 pt-2">
          <button
            type="button"
            :disabled="currentPage <= 1"
            @click="applyFilters(currentPage - 1)"
            class="px-4 py-2 rounded-xl border border-slate-300 bg-white text-sm font-medium text-slate-700 disabled:opacity-50 cursor-pointer"
          >
            Previous
          </button>
          <span class="text-sm text-slate-600">Page {{ currentPage }} of {{ lastPage }}</span>
          <button
            type="button"
            :disabled="currentPage >= lastPage"
            @click="applyFilters(currentPage + 1)"
            class="px-4 py-2 rounded-xl border border-slate-300 bg-white text-sm font-medium text-slate-700 disabled:opacity-50 cursor-pointer"
          >
            Next
          </button>
        </div>
      </div>
    </div>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import { getCurrentHostname, portalFetch } from '~/utils/api';

const route = useRoute();
const { company } = useThemeConfig();

definePageMeta({
  layout: false,
});

const filters = reactive({
  q: String(route.query.q || ''),
  l: String(route.query.l || ''),
  employment_type: String(route.query.employment_type || ''),
  work_mode: String(route.query.work_mode || ''),
  industry_id: String(route.query.industry_id || ''),
  industry: String(route.query.industry || ''),
  employer_id: String(route.query.employer_id || ''),
  sort: String(route.query.sort || 'featured'),
});

const currentPage = ref(Number(route.query.page || 1));

watch(
  () => route.query,
  (q) => {
    filters.q = String(q.q || '');
    filters.l = String(q.l || '');
    filters.employment_type = String(q.employment_type || '');
    filters.work_mode = String(q.work_mode || '');
    filters.industry_id = String(q.industry_id || '');
    filters.industry = String(q.industry || '');
    filters.employer_id = String(q.employer_id || '');
    filters.sort = String(q.sort || 'featured');
    currentPage.value = Number(q.page || 1);
  },
);

const hostname = getCurrentHostname();

const {
  data: jobPayload,
  pending,
  refresh,
} = await useAsyncData(
  () => `portal-jobs-${hostname}-${JSON.stringify(filters)}-${currentPage.value}`,
  async () => {
    try {
      return await portalFetch<any>('/api/portal/jobs', {
        query: {
          ...(filters.q ? { q: filters.q } : {}),
          ...(filters.l ? { l: filters.l } : {}),
          ...(filters.employment_type ? { employment_type: filters.employment_type } : {}),
          ...(filters.work_mode ? { work_mode: filters.work_mode } : {}),
          ...(filters.industry_id ? { industry_id: filters.industry_id } : {}),
          ...(filters.industry ? { industry: filters.industry } : {}),
          ...(filters.employer_id ? { employer_id: filters.employer_id } : {}),
          sort: filters.sort || 'featured',
          page: currentPage.value,
          per_page: 12,
        },
      });
    } catch {
      return null;
    }
  },
  { watch: [currentPage] },
);

const jobs = computed(() => jobPayload.value?.data?.data || []);
const total = computed(() => jobPayload.value?.data?.total || 0);
const lastPage = computed(() => jobPayload.value?.data?.last_page || 1);
const facets = computed(
  () => jobPayload.value?.facets || { industries: [], employment_types: [], work_modes: [] },
);

const hasActiveFilters = computed(() =>
  Boolean(
    filters.q ||
    filters.l ||
    filters.employment_type ||
    filters.work_mode ||
    filters.industry_id ||
    filters.industry ||
    filters.employer_id,
  ),
);

const applyFilters = async (page = 1) => {
  currentPage.value = page;
  await refresh();
};

const resetFilters = async () => {
  filters.q = '';
  filters.l = '';
  filters.employment_type = '';
  filters.work_mode = '';
  filters.industry_id = '';
  filters.industry = '';
  filters.employer_id = '';
  filters.sort = 'featured';
  currentPage.value = 1;
  await refresh();
};

const formatLabel = (val: string) =>
  String(val || '')
    .replace(/_/g, ' ')
    .replace(/\b\w/g, (c) => c.toUpperCase());

useHead({
  title: computed(() => `Browse Jobs - ${company.value?.name || 'Job Portal'}`),
});
</script>
