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
        <div class="flex justify-between items-center mb-8">
          <h2 class="text-3xl font-bold text-gray-900">Latest Job Openings</h2>
          <NuxtLink
            to="/jobs"
            class="text-primary-600 hover:text-primary-700 font-medium"
          >
            View All →
          </NuxtLink>
        </div>

        <!-- Job Cards Placeholder -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          <div
            v-for="i in 6"
            :key="i"
            class="bg-white p-6 rounded-lg shadow hover:shadow-lg transition"
          >
            <h3 class="text-lg font-semibold text-gray-900 mb-2">
              Sample Job {{ i }}
            </h3>
            <p class="text-gray-600 mb-4">Company Name</p>
            <div class="flex items-center justify-between">
              <span class="text-sm text-gray-500">Location</span>
              <span class="text-sm font-medium text-primary-600">$50k-$80k</span>
            </div>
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
import { computed } from "vue";

const { company, themeSlug, hasComponent, getComponentPath, getThemeComponent } = useThemeConfig();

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
  const mappedPath = getComponentPath("hero-section") || getComponentPath("hero") || getComponentPath("slider");
  if (mappedPath) return getThemeComponent(mappedPath);
  
  const activeThemeComponent = getThemeComponent(`${themeSlug.value || 'jobstock'}.components.hero-section`);
  if (activeThemeComponent) return activeThemeComponent;
  
  return getThemeComponent("jobstock.components.hero-section");
});

const bannerComponent = computed(() => resolveComponent("banner-with-search-job-form"));
const whyChooseUsComponent = computed(() => resolveComponent("why-choose-us"));
const testimonialComponent = computed(() => resolveComponent("testimonial"));
const readyToGetStartedComponent = computed(() => resolveComponent("ready-to-get-started"));
const featuredCompaniesComponent = computed(() => resolveComponent("featured-companies"));

// Set page meta
definePageMeta({
  layout: false,
});

useHead({
  title: computed(
    () => `${company.value?.name || "Job Portal"} - Find Your Dream Job`
  ),
  meta: [
    {
      name: "description",
      content: "Find your dream job with our white-label job portal platform",
    },
  ],
});
</script>
