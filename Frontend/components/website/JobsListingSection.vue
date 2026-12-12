<template>
  <section
    v-if="isVisible"
    :class="[
      mode === 'directory' ? profile.pageBgClass : profile.altSectionBgClass,
      spacingClass,
      profile.fontClass,
      sectionFrameClass,
    ]"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-8']">
      <!-- Header / Directory Toolbar -->
      <div v-if="mode === 'home'" class="space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-4">
          <div>
            <span :class="profile.kickerClass">{{ company?.name || 'Portal' }} Openings</span>
            <h2
              class="text-3xl md:text-4xl mt-1"
              :class="profile.headingClass"
              :style="headingStyle"
            >
              {{ headingText }}
            </h2>
            <p
              v-if="subheadingText"
              class="text-sm mt-1.5"
              :class="profile.mutedTextClass"
              :style="subheadingStyle"
            >
              {{ subheadingText }}
            </p>
          </div>
          <NuxtLink
            to="/jobs"
            class="text-sm font-semibold text-primary-600 hover:underline shrink-0"
          >
            Browse All Jobs &rarr;
          </NuxtLink>
        </div>

        <div
          v-if="facets.industries && facets.industries.length > 0"
          class="flex flex-wrap items-center gap-2"
        >
          <button
            type="button"
            class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition cursor-pointer"
            :class="!filters.industry_id ? profile.primaryBtnClass : profile.outlineBtnClass"
            @click="selectHomeIndustry('')"
          >
            All Roles
          </button>
          <button
            v-for="ind in facets.industries.slice(0, 5)"
            :key="ind.id"
            type="button"
            class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition cursor-pointer"
            :class="
              filters.industry_id === String(ind.id)
                ? profile.primaryBtnClass
                : profile.outlineBtnClass
            "
            @click="selectHomeIndustry(String(ind.id))"
          >
            {{ ind.name }}
          </button>
        </div>
      </div>

      <div v-else class="p-6 md:p-7 space-y-5" :class="cardClass">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div>
            <span :class="profile.kickerClass">{{ company?.name || 'Job Portal' }} Directory</span>
            <h1 class="text-3xl mt-1" :class="profile.headingClass" :style="headingStyle">
              {{ headingText || 'Browse Open Jobs' }}
            </h1>
            <p class="text-sm mt-1" :class="profile.mutedTextClass" :style="subheadingStyle">
              {{
                subheadingText || `Active positions published on ${company?.name || 'this portal'}.`
              }}
            </p>
          </div>
          <span class="px-3 py-1 text-xs font-semibold" :class="profile.badgeClass">
            {{ total }} open position(s)
          </span>
        </div>

        <form class="grid grid-cols-1 md:grid-cols-12 gap-3" @submit.prevent="applyFilters(1)">
          <input
            v-model="filters.q"
            type="text"
            placeholder="Job title, skills, or company..."
            class="md:col-span-4 px-4 py-2.5 text-sm outline-none"
            :class="inputClass"
          />
          <input
            v-model="filters.l"
            type="text"
            placeholder="City, state, or remote..."
            class="md:col-span-3 px-4 py-2.5 text-sm outline-none"
            :class="inputClass"
          />
          <select
            v-model="filters.employment_type"
            class="md:col-span-2 px-3 py-2.5 text-sm outline-none"
            :class="inputClass"
          >
            <option value="">All Types</option>
            <option v-for="et in facets.employment_types" :key="et" :value="et">
              {{ formatLabel(et) }}
            </option>
          </select>
          <select
            v-model="filters.work_mode"
            class="md:col-span-2 px-3 py-2.5 text-sm outline-none"
            :class="inputClass"
          >
            <option value="">Any Mode</option>
            <option v-for="wm in facets.work_modes" :key="wm" :value="wm">
              {{ formatLabel(wm) }}
            </option>
          </select>
          <button
            type="submit"
            class="md:col-span-1 py-2.5 px-4 text-sm cursor-pointer"
            :class="buttonClass"
            :style="buttonStyle"
          >
            Find
          </button>
        </form>

        <div v-if="filterPosition === 'top'" class="flex flex-wrap items-center gap-3 text-xs pt-1">
          <select
            v-model="filters.industry_id"
            class="px-3 py-1.5 text-xs outline-none"
            :class="inputClass"
            @change="applyFilters(1)"
          >
            <option value="">All Industries</option>
            <option v-for="ind in facets.industries" :key="ind.id" :value="String(ind.id)">
              {{ ind.name }}
            </option>
          </select>
          <select
            v-model="filters.exp_max"
            class="px-3 py-1.5 text-xs outline-none"
            :class="inputClass"
            @change="applyFilters(1)"
          >
            <option value="">Any Experience</option>
            <option value="1">Entry / 0–1 yr</option>
            <option value="3">Up to 3 yrs</option>
            <option value="5">Up to 5 yrs</option>
            <option value="8">Up to 8 yrs</option>
            <option value="15">8+ yrs</option>
          </select>
          <select
            v-model="filters.salary_min"
            class="px-3 py-1.5 text-xs outline-none"
            :class="inputClass"
            @change="applyFilters(1)"
          >
            <option value="">Any Salary</option>
            <option value="30000">30,000+</option>
            <option value="60000">60,000+</option>
            <option value="100000">100,000+</option>
            <option value="150000">150,000+</option>
          </select>
          <select
            v-model="filters.sort"
            class="px-3 py-1.5 text-xs outline-none"
            :class="inputClass"
            @change="applyFilters(1)"
          >
            <option value="featured">Recommended / Featured</option>
            <option value="latest">Newest First</option>
            <option value="salary_high">Highest Salary</option>
          </select>
          <button
            v-if="hasActiveFilters"
            type="button"
            class="text-primary-600 hover:underline font-semibold cursor-pointer"
            @click="resetFilters"
          >
            Reset Filters
          </button>
        </div>
      </div>

      <!-- Content Layout (optional left sidebar filters on directory) -->
      <div
        class="grid gap-6"
        :class="
          mode === 'directory' && filterPosition === 'left'
            ? 'grid-cols-1 lg:grid-cols-[260px_1fr]'
            : 'grid-cols-1'
        "
      >
        <aside
          v-if="mode === 'directory' && filterPosition === 'left'"
          class="p-5 space-y-4 h-fit"
          :class="cardClass"
        >
          <p class="text-xs font-bold uppercase tracking-wider" :class="profile.mutedTextClass">
            Refine Search
          </p>
          <div>
            <label class="block text-xs font-semibold mb-1.5" :class="profile.bodyTextClass">
              Industry
            </label>
            <select
              v-model="filters.industry_id"
              class="w-full px-3 py-2 text-xs outline-none"
              :class="inputClass"
              @change="applyFilters(1)"
            >
              <option value="">All Industries</option>
              <option v-for="ind in facets.industries" :key="ind.id" :value="String(ind.id)">
                {{ ind.name }}
              </option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold mb-1.5" :class="profile.bodyTextClass">
              Sort Order
            </label>
            <select
              v-model="filters.sort"
              class="w-full px-3 py-2 text-xs outline-none"
              :class="inputClass"
              @change="applyFilters(1)"
            >
              <option value="featured">Recommended / Featured</option>
              <option value="latest">Newest First</option>
              <option value="salary_high">Highest Salary</option>
            </select>
          </div>
          <button
            v-if="hasActiveFilters"
            type="button"
            class="w-full py-2 text-xs font-semibold cursor-pointer"
            :class="profile.outlineBtnClass"
            @click="resetFilters"
          >
            Reset All Filters
          </button>
        </aside>

        <div class="space-y-6 min-w-0">
          <!-- Loading Skeleton -->
          <div v-if="pending" class="grid gap-6" :class="cardsGridClass">
            <div v-for="i in 6" :key="i" class="p-6 animate-pulse space-y-3" :class="cardClass">
              <div class="h-5 rounded w-3/4 bg-current opacity-15" />
              <div class="h-4 rounded w-1/2 bg-current opacity-10" />
              <div class="h-4 rounded w-full bg-current opacity-10" />
            </div>
          </div>

          <!-- Empty State -->
          <ThemeEmptyState
            v-else-if="jobs.length === 0"
            :theme-slug="themeSlug"
            icon="briefcase"
            :title="mode === 'directory' ? 'No matching jobs found' : 'Discover open roles'"
            :description="
              mode === 'directory'
                ? 'Adjust your keyword, location, or employment filters to inspect all live opportunities.'
                : 'No jobs have been featured yet. Check back or browse the full directory.'
            "
            :action-label="hasActiveFilters ? 'Clear All Filters' : 'Register as Employer'"
            :action-to="hasActiveFilters ? '' : '/employer/register'"
            @action="resetFilters"
          />

          <!-- Jobs Cards Grid / List / Compact -->
          <div v-else class="grid gap-5" :class="cardsGridClass">
            <NuxtLink
              v-for="job in jobs"
              :key="job.id"
              :to="`/jobs/${job.slug}`"
              class="flex flex-col justify-between gap-4"
              :class="[
                cardClass,
                profile.cardHoverClass,
                effectiveLayout === 'compact' ? 'p-4' : 'p-6',
              ]"
            >
              <div class="space-y-3">
                <div class="flex items-start justify-between gap-3">
                  <div class="flex items-center gap-3 min-w-0">
                    <img
                      v-if="job.employer?.logo_url"
                      :src="job.employer.logo_url"
                      :alt="job.display_company_name"
                      class="w-12 h-12 rounded-xl object-contain bg-white p-1 border border-current/15 shrink-0"
                    />
                    <div
                      v-else
                      class="w-12 h-12 rounded-xl font-bold text-sm flex items-center justify-center shrink-0"
                      :class="profile.badgeClass"
                    >
                      {{
                        String(job.display_company_name || 'JP')
                          .slice(0, 2)
                          .toUpperCase()
                      }}
                    </div>
                    <div class="min-w-0">
                      <p class="text-xs truncate font-medium" :class="profile.kickerClass">
                        {{ job.industry?.name || job.display_company_name }}
                      </p>
                      <h3
                        class="text-lg leading-snug truncate flex items-center gap-1.5"
                        :class="profile.headingClass"
                      >
                        <span class="truncate">{{ job.title }}</span>
                        <svg
                          v-if="job.employer?.is_verified"
                          class="w-4 h-4 text-primary-600 shrink-0"
                          fill="currentColor"
                          viewBox="0 0 20 20"
                          aria-label="Verified Employer"
                        >
                          <path
                            fill-rule="evenodd"
                            d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                            clip-rule="evenodd"
                          />
                        </svg>
                      </h3>
                      <p class="text-xs truncate" :class="profile.mutedTextClass">
                        {{ job.display_company_name }}
                      </p>
                    </div>
                  </div>
                  <div v-if="showBadges" class="flex flex-wrap gap-1 shrink-0">
                    <span
                      v-if="job.is_urgent"
                      class="px-2 py-0.5 text-[11px] font-bold bg-rose-500/15 text-rose-600 rounded-md"
                    >
                      Urgent
                    </span>
                    <span
                      v-else-if="job.is_featured"
                      class="px-2 py-0.5 text-[11px] font-bold"
                      :class="profile.badgeClass"
                    >
                      Featured
                    </span>
                  </div>
                </div>

                <div class="flex flex-wrap gap-1.5 text-xs">
                  <span class="px-2.5 py-0.5 capitalize" :class="profile.badgeClass">
                    {{ formatLabel(job.employment_type) }}
                  </span>
                  <span class="px-2.5 py-0.5 capitalize" :class="profile.badgeClass">
                    {{ job.work_mode }}
                  </span>
                  <span
                    v-if="job.location_text || job.city?.name"
                    class="px-2.5 py-0.5"
                    :class="profile.badgeClass"
                  >
                    {{ job.location_text || job.city?.name }}
                  </span>
                </div>

                <div
                  v-if="effectiveLayout !== 'compact' && job.skills && job.skills.length > 0"
                  class="flex flex-wrap gap-1"
                >
                  <span
                    v-for="sk in job.skills.slice(0, 4)"
                    :key="sk.id"
                    class="px-2 py-0.5 text-[11px] opacity-85"
                    :class="profile.badgeClass"
                  >
                    {{ sk.name }}
                  </span>
                </div>
              </div>

              <div
                class="pt-3 border-t flex items-center justify-between text-xs font-semibold"
                :class="profile.dividerClass"
              >
                <span :class="profile.bodyTextClass">
                  <template v-if="job.hide_salary">Salary Disclosed in Interview</template>
                  <template v-else-if="job.salary_min || job.salary_max">
                    {{ job.currency }} {{ job.salary_min || 0 }} - {{ job.salary_max || '' }} /
                    {{ job.salary_type }}
                  </template>
                  <template v-else>Compensation Discussable</template>
                </span>
                <span class="text-primary-600">View Role &rarr;</span>
              </div>
            </NuxtLink>
          </div>

          <ThemePagination
            v-if="mode === 'directory'"
            :current-page="currentPage"
            :last-page="lastPage"
            :total="total"
            :theme-slug="themeSlug"
            @change="applyFilters"
          />
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import { getCurrentHostname, portalFetch } from '~/utils/api';
import ThemeEmptyState from './shared/ThemeEmptyState.vue';
import ThemePagination from './shared/ThemePagination.vue';

interface Props {
  mode?: 'home' | 'directory';
}

const props = withDefaults(defineProps<Props>(), {
  mode: 'directory',
});

const route = useRoute();
const { company, getPageMappingStyle } = useThemeConfig();

const {
  isVisible,
  headingText,
  subheadingText,
  containerStyle,
  headingStyle,
  subheadingStyle,
  buttonStyle,
  themeSlug,
  profile,
  cardClass,
  inputClass,
  buttonClass,
  containerClass,
  sectionFrameClass,
  spacingClass,
  gridClass,
  layoutMode,
  filterPosition,
  showBadges,
} = useResolvedSectionTheme('jobs-listing', {
  heading_text: props.mode === 'home' ? 'Open Job Opportunities' : 'Browse Open Jobs',
  subheading_text: 'Explore curated positions directly published by verified employers.',
});

const filters = reactive({
  q: String(route.query.q || ''),
  l: String(route.query.l || route.query.location || ''),
  employment_type: String(route.query.employment_type || ''),
  work_mode: String(route.query.work_mode || ''),
  industry_id: String(route.query.industry_id || ''),
  industry: String(route.query.industry || ''),
  employer_id: String(route.query.employer_id || ''),
  exp_max: String(route.query.exp_max || ''),
  salary_min: String(route.query.salary_min || ''),
  sort: String(route.query.sort || 'featured'),
});

const currentPage = ref(Number(route.query.page || 1));

watch(
  () => route.query,
  (q) => {
    filters.q = String(q.q || '');
    filters.l = String(q.l || q.location || '');
    filters.employment_type = String(q.employment_type || '');
    filters.work_mode = String(q.work_mode || '');
    filters.industry_id = String(q.industry_id || '');
    filters.industry = String(q.industry || '');
    filters.employer_id = String(q.employer_id || '');
    filters.exp_max = String(q.exp_max || '');
    filters.salary_min = String(q.salary_min || '');
    filters.sort = String(q.sort || 'featured');
    currentPage.value = Number(q.page || 1);
  },
);

const hostname = getCurrentHostname();
const perPage = computed(() => (props.mode === 'home' ? 6 : 12));

const {
  data: jobPayload,
  pending,
  refresh,
} = await useAsyncData(
  () => `portal-jobs-${props.mode}-${hostname}-${JSON.stringify(filters)}-${currentPage.value}`,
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
          ...(filters.exp_max ? { exp_max: filters.exp_max } : {}),
          ...(filters.salary_min ? { salary_min: filters.salary_min } : {}),
          sort: filters.sort || 'featured',
          page: currentPage.value,
          per_page: perPage.value,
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
    filters.employer_id ||
    filters.exp_max ||
    filters.salary_min,
  ),
);

const effectiveLayout = computed(() => {
  if (layoutMode.value && layoutMode.value !== 'grid') return layoutMode.value;
  const mapping = getPageMappingStyle('job_list');
  if (mapping === 'list' || mapping === 'compact') return mapping;
  return 'grid';
});

const cardsGridClass = computed(() => {
  if (effectiveLayout.value === 'list') return 'grid-cols-1';
  if (effectiveLayout.value === 'compact') return 'grid-cols-1 md:grid-cols-2';
  if (props.mode === 'home') {
    return jobs.value.length === 1 ? 'grid-cols-1' : 'grid-cols-1 lg:grid-cols-2';
  }
  return gridClass.value;
});

const selectHomeIndustry = async (industryId: string) => {
  filters.industry_id = industryId;
  await applyFilters(1);
};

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
  filters.exp_max = '';
  filters.salary_min = '';
  filters.sort = 'featured';
  currentPage.value = 1;
  await refresh();
};

const formatLabel = (val: string) =>
  String(val || '')
    .replace(/_/g, ' ')
    .replace(/\b\w/g, (c) => c.toUpperCase());
</script>
