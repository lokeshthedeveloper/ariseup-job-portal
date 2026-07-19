<template>
  <header class="bg-white shadow-sm border-b border-gray-100 sticky top-0 z-50 font-serif" v-if="isVisible" :style="containerStyle">
    <nav class="container mx-auto px-6 py-4">
      <div class="flex items-center justify-between">
        <!-- Logo -->
        <div class="flex items-center space-x-3">
          <div class="w-10 h-10 bg-primary-900 rounded-full flex items-center justify-center shadow-inner">
            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
            </svg>
          </div>
          <NuxtLink to="/" class="text-2xl font-bold tracking-tight text-primary-900 hover:text-primary-700 transition">
            {{ headingText || company?.name || "Job Portal" }}
          </NuxtLink>
        </div>

        <!-- Desktop Navigation -->
        <div class="hidden lg:flex items-center space-x-8 font-sans font-medium text-gray-600">
          <NuxtLink to="/" class="hover:text-primary-900 transition">Home</NuxtLink>
          <NuxtLink to="/jobs" class="hover:text-primary-900 transition">Jobs</NuxtLink>
          <NuxtLink to="/companies" class="hover:text-primary-900 transition">Companies</NuxtLink>
          <NuxtLink to="/about" class="hover:text-primary-900 transition">About Us</NuxtLink>
          
          <!-- Employers Dropdown Section -->
          <div class="relative group">
            <button class="flex items-center gap-1 hover:text-primary-900 transition focus:outline-none font-medium" :style="buttonStyle">
              <span>Employers</span>
              <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
              </svg>
            </button>
            <div class="absolute left-0 mt-2 w-48 bg-white border border-gray-100 rounded-lg shadow-lg hidden group-hover:block transition duration-200 py-1">
              <a :href="`${backendUrl}/company/login`" class="block px-4 py-2.5 text-sm text-gray-700 hover:bg-primary-50 hover:text-primary-900 transition">Employer Login</a>
              <a :href="`${backendUrl}/company/register`" class="block px-4 py-2.5 text-sm text-gray-700 hover:bg-primary-50 hover:text-primary-900 transition">Employer Register</a>
              <a :href="`${backendUrl}/company/logout`" class="block px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 hover:text-primary-900 transition">Employer Logout</a>
            </div>
          </div>
        </div>

        <!-- Auth Buttons -->
        <div class="hidden lg:flex items-center space-x-4 font-sans">
          <NuxtLink to="/employee/login" class="px-4 py-2 text-gray-600 hover:text-primary-900 font-medium transition">{{ secondaryButtonText || "Login" }}</NuxtLink>
          <NuxtLink to="/employee/register" class="px-6 py-2.5 bg-primary-900 text-white rounded-lg hover:bg-primary-800 transition shadow-sm font-medium">{{ buttonText || "Register" }}</NuxtLink>
        </div>

        <!-- Mobile Menu Button -->
        <button @click="toggleMenu" class="lg:hidden text-gray-600 hover:text-primary-900 transition" :style="buttonStyle">
          <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path v-if="!isMenuOpen" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            <path v-else stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      <!-- Mobile Menu -->
      <div v-if="isMenuOpen" class="lg:hidden mt-4 pb-4 border-t border-gray-100 pt-4 font-sans font-medium text-gray-600">
        <div class="flex flex-col space-y-4">
          <NuxtLink to="/" class="hover:text-primary-900 transition" @click="toggleMenu">Home</NuxtLink>
          <NuxtLink to="/jobs" class="hover:text-primary-900 transition" @click="toggleMenu">Jobs</NuxtLink>
          <NuxtLink to="/companies" class="hover:text-primary-900 transition" @click="toggleMenu">Companies</NuxtLink>
          <NuxtLink to="/about" class="hover:text-primary-900 transition" @click="toggleMenu">About Us</NuxtLink>
          
          <div class="border-t border-gray-150 pt-3 flex flex-col space-y-2">
            <span class="text-primary-900 text-xs font-bold uppercase tracking-wider">For Employers</span>
            <a :href="`${backendUrl}/company/login`" class="hover:text-primary-900 transition">Employer Login</a>
            <a :href="`${backendUrl}/company/register`" class="hover:text-primary-900 transition">Employer Register</a>
              <a :href="`${backendUrl}/company/logout`" class="hover:text-primary-900 transition">Employer Logout</a>
          </div>

          <div class="border-t border-gray-150 pt-3 flex flex-col space-y-2">
            <NuxtLink to="/employee/login" class="hover:text-primary-900 transition" @click="toggleMenu">{{ secondaryButtonText || "Candidate Login" }}</NuxtLink>
            <NuxtLink to="/employee/register" class="bg-primary-900 text-white py-2 text-center rounded-lg transition" @click="toggleMenu">Candidate Register</NuxtLink>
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
  bg_color: '#fafaf9',
  heading_color: '#1c1917',
  button_bg_color: '#b45309',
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
