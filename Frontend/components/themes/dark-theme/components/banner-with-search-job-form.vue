<template>
  <section
    class="bg-slate-950 py-24 border-b border-slate-800"
    v-if="isVisible"
    :style="containerStyle"
  >
    <div class="container mx-auto px-4">
      <div class="text-center max-w-4xl mx-auto">
        <span
          class="px-4 py-1.5 bg-indigo-500/10 border border-indigo-500/30 text-indigo-300 text-sm font-semibold rounded-full uppercase tracking-wider inline-block mb-6"
        >
          Find your future
        </span>
        <h1
          class="text-5xl md:text-6xl font-bold text-white mb-6 tracking-tight leading-tight"
          :style="headingStyle"
        >
          {{ headingText }}
        </h1>
        <p class="text-xl text-slate-300 mb-10 max-w-2xl mx-auto" :style="subheadingStyle">
          {{ subheadingText }}
        </p>

        <!-- Search Bar -->
        <div
          class="bg-slate-900 rounded-2xl shadow-2xl p-4 max-w-4xl mx-auto border border-slate-800"
        >
          <form @submit.prevent="handleSearch" class="flex flex-col md:flex-row gap-3">
            <div
              class="flex-1 flex items-center bg-slate-800/80 border border-slate-700 rounded-xl px-4 py-3 focus-within:ring-2 focus-within:ring-primary-500 focus-within:border-transparent transition"
            >
              <svg
                class="w-5 h-5 text-slate-400 mr-3"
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
                :placeholder="searchPlaceholder || 'Job title, keywords, or company'"
                class="w-full bg-transparent outline-none text-white placeholder-slate-400"
              />
            </div>
            <div
              class="flex-1 flex items-center bg-slate-800/80 border border-slate-700 rounded-xl px-4 py-3 focus-within:ring-2 focus-within:ring-primary-500 focus-within:border-transparent transition"
            >
              <svg
                class="w-5 h-5 text-slate-400 mr-3"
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
                :placeholder="locationPlaceholder || 'City, state, or remote'"
                class="w-full bg-transparent outline-none text-white placeholder-slate-400"
              />
            </div>
            <button
              type="submit"
              class="bg-primary-600 hover:bg-primary-700 text-white font-semibold px-8 py-3.5 rounded-xl transition transform hover:scale-[1.02] shadow-lg shadow-indigo-950/50 flex items-center justify-center gap-2"
              :style="buttonStyle"
            >
              <span>{{ buttonText }}</span>
            </button>
          </form>
        </div>

        <div class="mt-8 flex flex-wrap justify-center items-center gap-3 text-sm text-slate-400">
          <span>Popular Searches:</span>
          <NuxtLink
            to="/jobs?q=Remote"
            class="bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 px-3 py-1 rounded-full transition"
            >Remote</NuxtLink
          >
          <NuxtLink
            to="/jobs?q=Developer"
            class="bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 px-3 py-1 rounded-full transition"
            >Developer</NuxtLink
          >
          <NuxtLink
            to="/jobs?q=Marketing"
            class="bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 px-3 py-1 rounded-full transition"
            >Marketing</NuxtLink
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
  bg_color: '#0f172a',
  heading_color: '#ffffff',
  subheading_color: '#94a3b8',
  button_bg_color: '#4f46e5',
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
