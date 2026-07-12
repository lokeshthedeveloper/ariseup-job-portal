<template>
  <section class="bg-black text-white py-28 border-b-4 border-white relative overflow-hidden">
    <!-- Decorative background elements -->
    <div class="absolute right-0 top-0 w-96 h-96 bg-orange-600/10 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute left-0 bottom-0 w-96 h-96 bg-indigo-600/10 rounded-full blur-3xl pointer-events-none"></div>

    <div class="container mx-auto px-4 relative">
      <div class="text-center max-w-4xl mx-auto">
        <span class="inline-block px-5 py-2 bg-orange-500 text-black border-2 border-white font-black uppercase text-sm tracking-widest mb-8 shadow-[3px_3px_0px_0px_rgba(255,255,255,1)]">
          Zero Fluff. Just Careers.
        </span>
        <h1 class="text-6xl md:text-8xl font-black uppercase tracking-tight leading-none mb-8">
          FIND YOUR <span class="text-orange-500 underline decoration-4">DREAM JOB</span> NOW
        </h1>
        <p class="text-xl text-gray-400 font-bold uppercase tracking-wide mb-12 max-w-2xl mx-auto leading-relaxed">
          Connect with top employers and seize opportunities that match your potential.
        </p>

        <!-- Search Bar Form -->
        <div class="bg-black border-4 border-white p-6 max-w-4xl mx-auto shadow-[8px_8px_0px_0px_rgba(255,255,255,1)]">
          <form @submit.prevent="handleSearch" class="flex flex-col lg:flex-row gap-4">
            <div class="flex-1 flex items-center bg-neutral-900 border-2 border-white px-4 py-4 rounded-none focus-within:border-orange-500 transition">
              <svg class="w-6 h-6 text-orange-500 mr-3 stroke-[3]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
              </svg>
              <input
                v-model="searchQuery"
                type="text"
                placeholder="JOB TITLE, KEYWORDS OR COMPANY"
                class="w-full bg-transparent outline-none text-white placeholder-gray-600 font-black uppercase tracking-wider"
              />
            </div>
            <div class="flex-1 flex items-center bg-neutral-900 border-2 border-white px-4 py-4 rounded-none focus-within:border-orange-500 transition">
              <svg class="w-6 h-6 text-orange-500 mr-3 stroke-[3]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
              </svg>
              <input
                v-model="locationQuery"
                type="text"
                placeholder="CITY, STATE OR REMOTE"
                class="w-full bg-transparent outline-none text-white placeholder-gray-600 font-black uppercase tracking-wider"
              />
            </div>
            <button type="submit" class="bg-orange-500 hover:bg-white text-black border-2 border-white font-black uppercase px-10 py-4.5 rounded-none transition shadow-[4px_4px_0px_0px_rgba(255,255,255,1)] hover:shadow-none hover:translate-x-[4px] hover:translate-y-[4px] flex items-center justify-center gap-2">
              <span>SEARCH</span>
            </button>
          </form>
        </div>

        <div class="mt-10 flex flex-wrap justify-center items-center gap-4 text-xs font-black uppercase tracking-widest text-gray-500">
          <span>POPULAR:</span>
          <NuxtLink to="/jobs?q=Remote" class="bg-neutral-900 border border-white/20 text-white hover:border-orange-500 px-4 py-2 transition">REMOTE</NuxtLink>
          <NuxtLink to="/jobs?q=Developer" class="bg-neutral-900 border border-white/20 text-white hover:border-orange-500 px-4 py-2 transition">DEVELOPER</NuxtLink>
          <NuxtLink to="/jobs?q=Design" class="bg-neutral-900 border border-white/20 text-white hover:border-orange-500 px-4 py-2 transition">DESIGN</NuxtLink>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { ref } from 'vue';

const searchQuery = ref('');
const locationQuery = ref('');

const handleSearch = () => {
  const router = useRouter();
  router.push({
    path: '/jobs',
    query: {
      q: searchQuery.value || undefined,
      l: locationQuery.value || undefined
    }
  });
};
</script>
