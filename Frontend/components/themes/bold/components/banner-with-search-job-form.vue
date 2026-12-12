<template>
  <section
    class="bg-gradient-to-br from-primary-50 to-secondary-50 text-slate-900 py-28 border-b-4 border-primary-500 relative overflow-hidden"
    v-if="isVisible"
    :style="containerStyle"
  >
    <!-- Grid pattern background using primary brand color -->
    <div
      class="absolute inset-0 opacity-[0.04] pointer-events-none"
      style="
        background-image: radial-gradient(
          circle,
          rgb(var(--color-primary-500)) 2px,
          transparent 2px
        );
        background-size: 24px 24px;
      "
    ></div>

    <div class="container mx-auto px-4 relative">
      <div class="text-center max-w-4xl mx-auto">
        <span
          class="inline-block px-5 py-2 bg-secondary-500 text-white border-4 border-primary-500 font-black uppercase text-sm tracking-widest mb-8 shadow-[3px_3px_0px_0px_rgba(var(--color-primary-600),1)]"
        >
          Zero Fluff. Just Careers.
        </span>
        <h1
          class="text-5xl md:text-7xl font-black uppercase tracking-tight leading-none mb-8 text-primary-950"
          :style="headingStyle"
        >
          {{ headingText }}
        </h1>
        <p
          class="text-lg text-secondary-900/80 font-bold uppercase tracking-wide mb-12 max-w-2xl mx-auto leading-relaxed"
          :style="subheadingStyle"
        >
          {{ subheadingText }}
        </p>

        <!-- Search Bar Form -->
        <div
          class="bg-white border-4 border-primary-500 p-6 max-w-4xl mx-auto shadow-[10px_10px_0px_0px_rgba(var(--color-secondary-500),1)]"
        >
          <form @submit.prevent="handleSearch" class="flex flex-col lg:flex-row gap-4">
            <div
              class="flex-1 flex items-center bg-white border-4 border-primary-400 px-4 py-4 rounded-none focus-within:bg-secondary-50/50 transition"
            >
              <svg
                class="w-6 h-6 text-primary-600 mr-3 stroke-[3]"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                />
              </svg>
              <input
                v-model="searchQuery"
                type="text"
                placeholder="JOB TITLE, KEYWORDS OR COMPANY"
                class="w-full bg-transparent outline-none text-primary-950 placeholder-primary-300 font-black uppercase tracking-wider text-sm"
              />
            </div>
            <div
              class="flex-1 flex items-center bg-white border-4 border-primary-400 px-4 py-4 rounded-none focus-within:bg-secondary-50/50 transition"
            >
              <svg
                class="w-6 h-6 text-primary-600 mr-3 stroke-[3]"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"
                />
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"
                />
              </svg>
              <input
                v-model="locationQuery"
                type="text"
                placeholder="CITY, STATE OR REMOTE"
                class="w-full bg-transparent outline-none text-primary-950 placeholder-primary-300 font-black uppercase tracking-wider text-sm"
              />
            </div>
            <button
              type="submit"
              class="bg-secondary-500 hover:bg-secondary-600 text-white border-4 border-primary-500 font-black uppercase px-10 py-4.5 rounded-none transition shadow-[4px_4px_0px_0px_rgba(var(--color-primary-600),1)] hover:shadow-none hover:translate-x-[4px] hover:translate-y-[4px] flex items-center justify-center gap-2"
              :style="buttonStyle"
            >
              <span>SEARCH</span>
            </button>
          </form>
        </div>

        <div
          class="mt-10 flex flex-wrap justify-center items-center gap-4 text-xs font-black uppercase tracking-widest text-primary-950"
        >
          <span>POPULAR:</span>
          <NuxtLink
            to="/jobs?q=Remote"
            class="bg-white border-4 border-primary-500 text-primary-950 hover:bg-secondary-100 px-4 py-2 transition shadow-[3px_3px_0px_0px_rgba(var(--color-secondary-400),1)] hover:translate-x-[1px] hover:translate-y-[1px] hover:shadow-none"
            >REMOTE</NuxtLink
          >
          <NuxtLink
            to="/jobs?q=Developer"
            class="bg-white border-4 border-primary-500 text-primary-950 hover:bg-secondary-100 px-4 py-2 transition shadow-[3px_3px_0px_0px_rgba(var(--color-secondary-400),1)] hover:translate-x-[1px] hover:translate-y-[1px] hover:shadow-none"
            >DEVELOPER</NuxtLink
          >
          <NuxtLink
            to="/jobs?q=Design"
            class="bg-white border-4 border-primary-500 text-primary-950 hover:bg-secondary-100 px-4 py-2 transition shadow-[3px_3px_0px_0px_rgba(var(--color-secondary-400),1)] hover:translate-x-[1px] hover:translate-y-[1px] hover:shadow-none"
            >DESIGN</NuxtLink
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
  bg_color: '#ffffff',
  heading_color: '#0f172a',
  subheading_color: '#334155',
  button_bg_color: '#f59e0b',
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
