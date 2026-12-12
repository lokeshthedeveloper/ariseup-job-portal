<template>
  <section
    class="bg-gradient-to-br from-purple-900 via-primary-800 to-fuchsia-900 text-white py-20"
    v-if="isVisible"
    :style="containerStyle"
  >
    <div class="container mx-auto px-4">
      <div class="text-center max-w-4xl mx-auto">
        <h1 class="text-4xl md:text-6xl font-extrabold tracking-tight mb-5" :style="headingStyle">
          {{ headingText || 'Find Your Dream Job Today' }}
        </h1>
        <p
          class="text-lg md:text-xl text-purple-100 mb-10 max-w-2xl mx-auto"
          :style="subheadingStyle"
        >
          {{ subheadingText || 'Discover curated roles from hiring teams on our portal.' }}
        </p>

        <form
          @submit.prevent="handleSearch"
          class="bg-white rounded-2xl shadow-xl p-3 max-w-3xl mx-auto flex flex-col md:flex-row gap-3"
        >
          <div class="flex-1 flex items-center border border-slate-200 rounded-xl px-4 py-3">
            <svg
              class="w-5 h-5 text-slate-400 mr-3 shrink-0"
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
              class="w-full bg-transparent outline-none text-slate-800 placeholder-slate-400 text-sm"
            />
          </div>

          <div class="flex-1 flex items-center border border-slate-200 rounded-xl px-4 py-3">
            <svg
              class="w-5 h-5 text-slate-400 mr-3 shrink-0"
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
              class="w-full bg-transparent outline-none text-slate-800 placeholder-slate-400 text-sm"
            />
          </div>

          <button
            type="submit"
            class="px-7 py-3 bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-xl transition shrink-0 text-sm"
            :style="buttonStyle"
          >
            {{ buttonText || 'Search Jobs' }}
          </button>
        </form>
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
  containerStyle,
  headingStyle,
  subheadingStyle,
  buttonStyle,
  searchPlaceholder,
  locationPlaceholder,
} = useComponentSettings('hero-section', {
  heading_text: 'Find Your Dream Job Today',
  subheading_text: 'Discover thousands of job opportunities from top employers on our portal.',
  button_text: 'Search Jobs',
  bg_color: '#3b0764',
  heading_color: '#ffffff',
  subheading_color: '#e9d5ff',
  button_bg_color: '#7c3aed',
  button_text_color: '#ffffff',
});

const searchQuery = ref('');
const locationQuery = ref('');

const handleSearch = () => {
  navigateTo({
    path: '/jobs',
    query: {
      ...(searchQuery.value ? { q: searchQuery.value } : {}),
      ...(locationQuery.value ? { l: locationQuery.value } : {}),
    },
  });
};
</script>
