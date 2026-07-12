<template>
  <header class="bg-black text-white border-b-4 border-white sticky top-0 z-50">
    <nav class="container mx-auto px-4 py-5">
      <div class="flex items-center justify-between">
        <!-- Logo -->
        <div class="flex items-center space-x-4">
          <div class="w-12 h-12 bg-orange-500 border-2 border-white rounded-none flex items-center justify-center shadow-[3px_3px_0px_0px_rgba(255,255,255,1)]">
            <svg class="w-7 h-7 text-black stroke-[3]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
            </svg>
          </div>
          <NuxtLink to="/" class="text-3xl font-black uppercase tracking-wider hover:text-orange-500 transition">
            {{ company?.name || 'Job Portal' }}
          </NuxtLink>
        </div>

        <!-- Desktop Navigation -->
        <div class="hidden lg:flex items-center space-x-8 font-black uppercase tracking-wide">
          <NuxtLink to="/" class="hover:text-orange-500 transition">Home</NuxtLink>
          <NuxtLink to="/jobs" class="hover:text-orange-500 transition">Jobs</NuxtLink>
          <NuxtLink to="/companies" class="hover:text-orange-500 transition">Companies</NuxtLink>
          <NuxtLink to="/about" class="hover:text-orange-500 transition">About</NuxtLink>
          
          <!-- Employers Dropdown Section -->
          <div class="relative group">
            <button class="flex items-center gap-1 hover:text-orange-500 transition focus:outline-none uppercase font-black">
              <span>Employers</span>
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M19 9l-7 7-7-7" />
              </svg>
            </button>
            <div class="absolute left-0 mt-2 w-48 bg-black border-2 border-white rounded-none shadow-[4px_4px_0px_0px_rgba(255,255,255,1)] hidden group-hover:block transition duration-200">
              <a :href="`${backendUrl}/company/login`" class="block px-4 py-3 text-sm hover:bg-orange-500 hover:text-black transition border-b border-white/20">Employer Login</a>
              <a :href="`${backendUrl}/company/register`" class="block px-4 py-3 text-sm hover:bg-orange-500 hover:text-black transition">Employer Register</a>
              <a :href="`${backendUrl}/company/logout`" class="block px-4 py-3 text-sm hover:bg-red-500 hover:text-black transition">Employer Logout</a>
            </div>
          </div>
        </div>

        <!-- Auth Buttons -->
        <div class="hidden lg:flex items-center space-x-4">
          <NuxtLink to="/employee/login" class="px-5 py-2.5 font-black uppercase hover:text-orange-500 transition">
            Login
          </NuxtLink>
          <NuxtLink to="/employee/register" class="px-6 py-2.5 bg-orange-500 text-black border-2 border-white font-black uppercase rounded-none hover:bg-white hover:text-black transition shadow-[3px_3px_0px_0px_rgba(255,255,255,1)] hover:shadow-none hover:translate-x-[3px] hover:translate-y-[3px]">
            Sign Up
          </NuxtLink>
        </div>

        <!-- Mobile Menu Button -->
        <button @click="toggleMenu" class="lg:hidden text-white hover:text-orange-500 transition">
          <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path v-if="!isMenuOpen" stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M4 6h16M4 12h16M4 18h16" />
            <path v-else stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      <!-- Mobile Menu -->
      <div v-if="isMenuOpen" class="lg:hidden mt-6 pb-4 border-t-2 border-white/20 pt-6 font-black uppercase tracking-wider">
        <div class="flex flex-col space-y-5">
          <NuxtLink to="/" class="hover:text-orange-500 transition" @click="toggleMenu">Home</NuxtLink>
          <NuxtLink to="/jobs" class="hover:text-orange-500 transition" @click="toggleMenu">Jobs</NuxtLink>
          <NuxtLink to="/companies" class="hover:text-orange-500 transition" @click="toggleMenu">Companies</NuxtLink>
          <NuxtLink to="/about" class="hover:text-orange-500 transition" @click="toggleMenu">About</NuxtLink>
          
          <div class="border-t-2 border-white/10 pt-4 flex flex-col space-y-3">
            <span class="text-orange-500 text-sm tracking-widest font-black">For Employers</span>
            <a :href="`${backendUrl}/company/login`" class="hover:text-white/80 transition">Employer Login</a>
            <a :href="`${backendUrl}/company/register`" class="hover:text-white/80 transition">Employer Register</a>
              <a :href="`${backendUrl}/company/logout`" class="hover:text-white/80 transition">Employer Logout</a>
          </div>

          <div class="border-t-2 border-white/10 pt-4 flex flex-col space-y-3">
            <NuxtLink to="/employee/login" class="hover:text-orange-500 transition" @click="toggleMenu">Candidate Login</NuxtLink>
            <NuxtLink to="/employee/register" class="bg-orange-500 text-black border-2 border-white py-3 text-center transition" @click="toggleMenu">Candidate Sign Up</NuxtLink>
          </div>
        </div>
      </div>
    </nav>
  </header>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue';

const { company } = useThemeConfig();
const isMenuOpen = ref(false);

const toggleMenu = () => {
  isMenuOpen.value = !isMenuOpen.value;
};

const backendUrl = computed(() => {
  if (import.meta.client) {
    const host = window.location.hostname;
    return host === 'localhost' || host === '127.0.0.1' ? 'http://localhost:8000' : `${window.location.protocol}//${host}:8000`;
  }
  return 'http://localhost:8000';
});
</script>
