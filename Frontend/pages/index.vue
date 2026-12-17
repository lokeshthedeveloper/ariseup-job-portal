<template>
  <NuxtLayout name="theme">
    <component :is="heroComponent" v-if="showHeroSection" data-component="hero-section" />

    <component
      :is="bannerComponent"
      v-if="isComponentVisible('banner-with-search-job-form', true)"
      data-component="banner-with-search-job-form"
    />

    <JobsListingSection
      v-if="isComponentVisible('jobs-listing', true)"
      data-component="jobs-listing"
      mode="home"
    />

    <component
      :is="whyChooseUsComponent"
      v-if="isComponentVisible('why-choose-us', true)"
      data-component="why-choose-us"
    />

    <component
      :is="featuredCompaniesComponent"
      v-if="isComponentVisible('featured-companies', true)"
      data-component="featured-companies"
    />

    <component
      :is="testimonialComponent"
      v-if="isComponentVisible('testimonial', true)"
      data-component="testimonial"
    />

    <component
      :is="readyToGetStartedComponent"
      v-if="isComponentVisible('ready-to-get-started', true)"
      data-component="ready-to-get-started"
    />
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import JobsListingSection from '~/components/website/JobsListingSection.vue';

const { company, resolveThemeComponent, isComponentVisible } = useThemeConfig();

const showHeroSection = computed(
  () =>
    isComponentVisible('hero-section', true) &&
    isComponentVisible('hero', true) &&
    isComponentVisible('slider', true),
);

const heroComponent = computed(() => resolveThemeComponent('hero-section'));
const bannerComponent = computed(() => resolveThemeComponent('banner-with-search-job-form'));
const whyChooseUsComponent = computed(() => resolveThemeComponent('why-choose-us'));
const testimonialComponent = computed(() => resolveThemeComponent('testimonial'));
const featuredCompaniesComponent = computed(() => resolveThemeComponent('featured-companies'));
const readyToGetStartedComponent = computed(() => resolveThemeComponent('ready-to-get-started'));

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
