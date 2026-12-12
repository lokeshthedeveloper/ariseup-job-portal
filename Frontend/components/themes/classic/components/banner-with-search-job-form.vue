<template>
  <section
    class="bg-gradient-to-b from-primary-50 to-white py-24 font-serif border-b border-gray-100"
    v-if="isVisible"
    :style="containerStyle"
  >
    <div class="container mx-auto px-6">
      <div class="text-center max-w-3xl mx-auto">
        <span
          class="text-primary-900 font-sans font-bold text-xs uppercase tracking-widest bg-primary-50 border border-primary-100 px-4 py-1.5 rounded-full inline-block mb-6"
        >
          Find Your Career Path
        </span>
        <h1
          class="text-4xl md:text-5xl font-bold tracking-tight text-slate-900 mb-6 leading-tight"
          :style="headingStyle"
        >
          {{ headingText }}
        </h1>
        <p class="text-lg text-slate-600 font-sans max-w-xl mx-auto mb-12" :style="subheadingStyle">
          {{ subheadingText }}
        </p>

        <!-- Search Bar Card -->
        <div class="bg-white rounded-2xl shadow-xl border border-slate-100 p-5 max-w-4xl mx-auto">
          <form
            @submit.prevent="handleSearch"
            class="flex flex-col md:flex-row gap-4 font-sans text-sm"
          >
            <div
              class="flex-1 flex items-center border border-gray-200 rounded-xl px-4 py-3 focus-within:ring-1 focus-within:ring-primary-950 focus-within:border-primary-950 transition"
            >
              <svg
                class="w-5 h-5 text-gray-400 mr-3"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                />
              </svg>
              <input
                v-model="searchQuery"
                type="text"
                placeholder="Job title, skills, or business"
                class="w-full bg-transparent outline-none text-slate-700 placeholder-slate-400"
              />
            </div>
            <div
              class="flex-1 flex items-center border border-gray-200 rounded-xl px-4 py-3 focus-within:ring-1 focus-within:ring-primary-950 focus-within:border-primary-950 transition"
            >
              <svg
                class="w-5 h-5 text-gray-400 mr-3"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"
                />
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"
                />
              </svg>
              <input
                v-model="locationQuery"
                type="text"
                placeholder="Location (city or remote)"
                class="w-full bg-transparent outline-none text-slate-700 placeholder-slate-400"
              />
            </div>
            <button
              type="submit"
              class="bg-primary-900 hover:bg-primary-850 text-white font-semibold px-8 py-3.5 rounded-xl transition shadow-md flex items-center justify-center gap-2"
              :style="buttonStyle"
            >
              <span>Find Jobs</span>
            </button>
          </form>
        </div>

        <div
          class="mt-8 flex flex-wrap justify-center items-center gap-4 text-xs font-sans text-slate-500"
        >
          <span class="font-bold">Trending Searches:</span>
          <NuxtLink
            to="/jobs?q=Remote"
            class="border border-slate-200 hover:border-slate-300 text-slate-700 px-3 py-1 rounded-md transition"
            >Remote</NuxtLink
          >
          <NuxtLink
            to="/jobs?q=Consultant"
            class="border border-slate-200 hover:border-slate-300 text-slate-700 px-3 py-1 rounded-md transition"
            >Consultant</NuxtLink
          >
          <NuxtLink
            to="/jobs?q=Engineer"
            class="border border-slate-200 hover:border-slate-300 text-slate-700 px-3 py-1 rounded-md transition"
            >Engineer</NuxtLink
          >
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { useComponentSettings } from '~/composables/useComponentSettings';

const {
  isVisible,
  headingText,
  subheadingText,
  buttonText,
  textColor,
  containerStyle,
  headingStyle,
  subheadingStyle,
  buttonStyle,
  searchPlaceholder,
  locationPlaceholder,
} = useComponentSettings('banner-with-search-job-form', {
  heading_text: 'Find Your Dream Job Today',
  subheading_text: 'Connect with top employers and discover opportunities tailored for you',
  button_text: 'Search Jobs',
  bg_color: '#fafaf9',
  heading_color: '#1c1917',
  subheading_color: '#57534e',
  button_bg_color: '#b45309',
  button_text_color: '#ffffff',
});

const searchQuery = ref('');
const locationQuery = ref('');

const handleSearch = () => {
  const router = useRouter();
  router.push({
    path: '/jobs',
    query: {
      q: searchQuery.value || undefined,
      l: locationQuery.value || undefined,
    },
  });
};
</script>
