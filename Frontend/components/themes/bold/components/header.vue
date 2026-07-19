<template>
  <header class="bg-white text-slate-900 border-b-4 border-primary-500 sticky top-0 z-50 shadow-sm" v-if="isVisible" :style="containerStyle">
    <nav class="container mx-auto px-4 py-5">
      <div class="flex items-center justify-between">
        <!-- Logo -->
        <div class="flex items-center space-x-4">
          <div class="w-12 h-12 bg-primary-500 border-4 border-secondary-500 rounded-none flex items-center justify-center shadow-[3px_3px_0px_0px_rgba(var(--color-secondary-500),1)]">
            <svg class="w-7 h-7 text-white stroke-[3]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
            </svg>
          </div>
          <NuxtLink to="/" class="text-3xl font-black uppercase tracking-wider text-slate-900 hover:text-primary-600 transition">
            {{ headingText || company?.name || "Job Portal" }}
          </NuxtLink>
        </div>

        <!-- Desktop Navigation -->
        <div class="hidden lg:flex items-center space-x-8 font-black uppercase tracking-wide text-slate-700">
          <NuxtLink to="/" class="hover:text-primary-600 transition">Home</NuxtLink>
          <NuxtLink to="/jobs" class="hover:text-primary-600 transition">Jobs</NuxtLink>
          <NuxtLink to="/companies" class="hover:text-primary-600 transition">Companies</NuxtLink>
          <NuxtLink to="/about" class="hover:text-primary-600 transition">About</NuxtLink>
          
          <!-- Employers Dropdown Section -->
          <div class="relative group">
            <button class="flex items-center gap-1 hover:text-primary-600 transition focus:outline-none uppercase font-black" :style="buttonStyle">
              <span>Employers</span>
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M19 9l-7 7-7-7" />
              </svg>
            </button>
            <div class="absolute left-0 mt-2 w-48 bg-white border-4 border-primary-500 rounded-none shadow-[4px_4px_0px_0px_rgba(var(--color-secondary-500),1)] hidden group-hover:block transition duration-200 z-50">
              <a :href="`${backendUrl}/company/login`" class="block px-4 py-3 text-sm text-slate-800 hover:bg-primary-500 hover:text-white transition border-b border-primary-100 font-bold">Employer Login</a>
              <a :href="`${backendUrl}/company/register`" class="block px-4 py-3 text-sm text-slate-800 hover:bg-primary-500 hover:text-white transition font-bold">Employer Register</a>
              <a :href="`${backendUrl}/company/logout`" class="block px-4 py-3 text-sm text-red-600 hover:bg-red-500 hover:text-white transition font-bold">Employer Logout</a>
            </div>
          </div>
        </div>

        <!-- Auth Buttons -->
        <div class="hidden lg:flex items-center space-x-4">
          <NuxtLink to="/employee/login" class="px-5 py-2.5 font-black uppercase text-slate-700 hover:text-primary-600 transition">{{ secondaryButtonText || "Login" }}</NuxtLink>
          <NuxtLink to="/employee/register" class="px-6 py-2.5 bg-secondary-500 text-white border-4 border-primary-500 font-black uppercase rounded-none hover:bg-primary-500 hover:text-white transition shadow-[3px_3px_0px_0px_rgba(var(--color-primary-500),1)] hover:shadow-none hover:translate-x-[3px] hover:translate-y-[3px]">{{ buttonText || "Sign Up" }}</NuxtLink>
        </div>

        <!-- Mobile Menu Button -->
        <button @click="toggleMenu" class="lg:hidden text-slate-900 hover:text-primary-600 transition" :style="buttonStyle">
          <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path v-if="!isMenuOpen" stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M4 6h16M4 12h16M4 18h16" />
            <path v-else stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      <!-- Mobile Menu -->
      <div v-if="isMenuOpen" class="lg:hidden mt-6 pb-4 border-t-2 border-primary-100 pt-6 font-black uppercase tracking-wider text-slate-700">
        <div class="flex flex-col space-y-5">
          <NuxtLink to="/" class="hover:text-primary-600 transition" @click="toggleMenu">Home</NuxtLink>
          <NuxtLink to="/jobs" class="hover:text-primary-600 transition" @click="toggleMenu">Jobs</NuxtLink>
          <NuxtLink to="/companies" class="hover:text-primary-600 transition" @click="toggleMenu">Companies</NuxtLink>
          <NuxtLink to="/about" class="hover:text-primary-600 transition" @click="toggleMenu">About</NuxtLink>
          
          <div class="border-t-2 border-primary-100 pt-4 flex flex-col space-y-3">
            <span class="text-secondary-500 text-sm tracking-widest font-black">For Employers</span>
            <a :href="`${backendUrl}/company/login`" class="hover:text-primary-600 transition">Employer Login</a>
            <a :href="`${backendUrl}/company/register`" class="hover:text-primary-600 transition">Employer Register</a>
            <a :href="`${backendUrl}/company/logout`" class="hover:text-red-500 transition">Employer Logout</a>
          </div>

          <div class="border-t-2 border-primary-100 pt-4 flex flex-col space-y-3">
            <NuxtLink to="/employee/login" class="hover:text-primary-600 transition" @click="toggleMenu">{{ secondaryButtonText || "Candidate Login" }}</NuxtLink>
            <NuxtLink to="/employee/register" class="bg-secondary-500 text-white border-4 border-primary-500 py-3 text-center transition shadow-[3px_3px_0px_0px_rgba(var(--color-primary-500),1)]" @click="toggleMenu">{{ buttonText || "Candidate Sign Up" }}</NuxtLink>
          </div>
        </div>
      </div>
    </nav>
  </header>
</template>

<script setup lang="ts">
import { useComponentSettings } from '~/composables/useComponentSettings';

const {isVisible, headingText, buttonText, textColor, containerStyle, headingStyle, subheadingStyle, buttonStyle, secondaryButtonText} = useComponentSettings('header', {
  heading_text: 'Company Portal',
  button_text: 'Get Started',
  secondary_button_text: 'Login',
  bg_color: '#ffffff',
  heading_color: '#0f172a',
  button_bg_color: '#0f172a',
  button_text_color: '#ffffff'
});

import { ref, computed } from 'vue';

const { company } = useThemeConfig();
const isMenuOpen = ref(false);

const toggleMenu = () => {
  isMenuOpen.value = !isMenuOpen.value;
};

const backendUrl = useBackendUrl();
</script>
