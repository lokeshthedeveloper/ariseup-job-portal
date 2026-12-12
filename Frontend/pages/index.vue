<template>
  <NuxtLayout name="theme">
    <!-- Banner Section / Hero Section -->
    <component :is="bannerComponent" />
    <component
      v-if="hasComponent('hero-section') || hasComponent('hero') || hasComponent('slider')"
      :is="heroComponent"
    />

    <!-- Features Section / Why Choose Us -->
    <component :is="whyChooseUsComponent" />

    <!-- Testimonials Section -->
    <component :is="testimonialComponent" />

    <!-- Jobs Listing Section - Only if enabled -->
    <section v-if="hasComponent('jobs-listing')" class="py-16 bg-gray-50">
      <div class="container mx-auto px-4">
        <div class="flex flex-wrap justify-between items-center gap-4 mb-8">
          <div>
            <h2 class="text-3xl font-bold text-gray-900">Open Job Opportunities</h2>
            <p class="text-sm text-gray-600 mt-1">
              Explore curated openings published by verified employers on
              {{ company?.name || 'this portal' }}.
            </p>
          </div>
          <NuxtLink
            to="/jobs"
            class="text-primary-600 hover:text-primary-700 font-semibold text-sm"
          >
            Browse All Jobs →
          </NuxtLink>
        </div>

        <div
          v-if="latestJobs.length > 0"
          class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6"
        >
          <NuxtLink
            v-for="job in latestJobs"
            :key="job.id"
            :to="`/jobs/${job.slug}`"
            class="bg-white p-6 rounded-2xl border border-gray-200 hover:border-primary-300 hover:shadow-md transition flex flex-col justify-between space-y-4"
          >
            <div>
              <div class="flex items-start justify-between gap-2 mb-1">
                <p class="text-xs font-semibold text-gray-500">{{ job.display_company_name }}</p>
                <span
                  v-if="job.is_urgent"
                  class="px-2 py-0.5 rounded-full bg-red-50 text-red-700 text-[11px] font-bold"
                  >Urgent</span
                >
              </div>
              <h3 class="text-lg font-bold text-gray-900 mb-2">{{ job.title }}</h3>
              <div class="flex flex-wrap gap-1.5 text-xs text-gray-600">
                <span class="px-2 py-0.5 bg-gray-100 rounded capitalize">{{
                  job.employment_type.replace(/_/g, ' ')
                }}</span>
                <span class="px-2 py-0.5 bg-gray-100 rounded capitalize">{{ job.work_mode }}</span>
              </div>
            </div>
            <div class="flex items-center justify-between pt-3 border-t border-gray-100 text-xs">
              <span class="text-gray-500">{{
                job.location_text || job.city?.name || 'Remote'
              }}</span>
              <span class="font-semibold text-primary-600">
                <template v-if="job.hide_salary">Salary Disclosed</template>
                <template v-else-if="job.salary_min || job.salary_max"
                  >{{ job.currency }} {{ job.salary_min || 0 }}+</template
                >
                <template v-else>View Role →</template>
              </span>
            </div>
          </NuxtLink>
        </div>

        <div v-else class="bg-white rounded-2xl border border-gray-200 p-8 text-center shadow-xs">
          <p class="text-base font-semibold text-gray-900 mb-2">
            Discover active positions tailored to your skills
          </p>
          <p class="text-sm text-gray-600 max-w-xl mx-auto mb-6">
            Filter live opportunities by location, work mode, experience level, and salary range on
            the jobs board.
          </p>
          <div class="flex flex-wrap items-center justify-center gap-3">
            <NuxtLink
              to="/jobs"
              class="px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-xl text-sm transition"
            >
              View Open Jobs
            </NuxtLink>
            <NuxtLink
              to="/employer/register"
              class="px-5 py-2.5 bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 font-semibold rounded-xl text-sm transition"
            >
              Post a Job as Employer
            </NuxtLink>
          </div>
        </div>
      </div>
    </section>

    <!-- Featured Companies Section -->
    <component :is="featuredCompaniesComponent" />

    <!-- CTA Section / Ready to Get Started -->
    <component :is="readyToGetStartedComponent" />
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { getCurrentHostname, portalFetch } from '~/utils/api';

const { company, themeSlug, hasComponent, getComponentPath, getThemeComponent } = useThemeConfig();
const hostname = getCurrentHostname();

const { data: latestJobsData } = await useAsyncData(`home-jobs-${hostname}`, async () => {
  try {
    const res = await portalFetch<any>('/api/portal/jobs', { query: { per_page: 6 } });
    return res?.data?.data || [];
  } catch {
    return [];
  }
});

const latestJobs = computed(() => latestJobsData.value || []);

// Helper to resolve component path. Prioritizes API mapping -> active theme -> default-theme
const resolveComponent = (slug: string) => {
  // 1. API Mapping
  const mappedPath = getComponentPath(slug);
  if (mappedPath) return getThemeComponent(mappedPath);

  // 2. Active Theme
  const activeThemePath = `${themeSlug.value || 'default-theme'}.components.${slug}`;
  const activeThemeComponent = getThemeComponent(activeThemePath);
  if (activeThemeComponent) return activeThemeComponent;

  // 3. Default Theme Fallback
  return getThemeComponent(`default-theme.components.${slug}`);
};

// Dynamically load components based on active theme
const heroComponent = computed(() => {
  const mappedPath =
    getComponentPath('hero-section') || getComponentPath('hero') || getComponentPath('slider');
  if (mappedPath) return getThemeComponent(mappedPath);

  const activeThemeComponent = getThemeComponent(
    `${themeSlug.value || 'creative'}.components.hero-section`,
  );
  if (activeThemeComponent) return activeThemeComponent;

  return getThemeComponent('creative.components.hero-section');
});

const bannerComponent = computed(() => resolveComponent('banner-with-search-job-form'));
const whyChooseUsComponent = computed(() => resolveComponent('why-choose-us'));
const testimonialComponent = computed(() => resolveComponent('testimonial'));
const readyToGetStartedComponent = computed(() => resolveComponent('ready-to-get-started'));
const featuredCompaniesComponent = computed(() => resolveComponent('featured-companies'));

// Set page meta
definePageMeta({
  layout: false,
});

useHead({
  title: computed(() => `${company.value?.name || 'Job Portal'} - Find Your Dream Job`),
  meta: [
    {
      name: 'description',
      content: 'Find your dream job with our white-label job portal platform',
    },
  ],
});
</script>
