<template>
  <NuxtLayout name="theme">
    <template v-if="showHeroSection" #hero>
      <component :is="heroComponent" />
    </template>

    <component :is="bannerComponent" />

    <JobsListingSection v-if="isComponentVisible('jobs-listing', true)" mode="home" />

    <component :is="whyChooseUsComponent" />

    <component :is="featuredCompaniesComponent" />

    <component :is="testimonialComponent" />

    <component :is="readyToGetStartedComponent" />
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
