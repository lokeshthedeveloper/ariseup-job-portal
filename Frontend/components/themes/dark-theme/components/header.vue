<template>
  <header class="bg-gradient-to-r from-gray-900 via-gray-800 to-gray-900 shadow-2xl sticky top-0 z-50" v-if="isVisible" :style="containerStyle">
    <nav class="container mx-auto px-4 py-4">
      <div class="flex items-center justify-between">
        <!-- Logo -->
        <div class="flex items-center space-x-3">
          <div class="w-10 h-10 bg-gradient-to-br from-primary-500 to-secondary-600 rounded-lg flex items-center justify-center shadow-lg">
            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
            </svg>
          </div>
          <NuxtLink to="/" class="text-2xl font-bold bg-gradient-to-r from-primary-400 to-secondary-400 bg-clip-text text-transparent hover:from-primary-300 hover:to-secondary-300 transition">
            {{ headingText || company?.name || "Job Portal" }}
          </NuxtLink>
        </div>

        <!-- Desktop Navigation -->
        <div class="hidden md:flex items-center space-x-8">
          <NuxtLink to="/" class="text-gray-300 hover:text-primary-400 font-medium transition-all duration-300 hover:scale-110">
            Home
          </NuxtLink>
          <NuxtLink to="/jobs" class="text-gray-300 hover:text-primary-400 font-medium transition-all duration-300 hover:scale-110">
            Jobs
          </NuxtLink>
          <NuxtLink to="/companies" class="text-gray-300 hover:text-primary-400 font-medium transition-all duration-300 hover:scale-110">
            Companies
          </NuxtLink>
          <NuxtLink to="/about" class="text-gray-300 hover:text-primary-400 font-medium transition-all duration-300 hover:scale-110">
            About
          </NuxtLink>

          <!-- Employers Dropdown -->
          <div class="relative group">
            <button class="flex items-center gap-1 text-gray-300 hover:text-primary-400 font-medium transition focus:outline-none" :style="buttonStyle">
              <span>Employers</span>
              <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
              </svg>
            </button>
            <div class="absolute left-0 mt-2 w-48 bg-gray-800 border border-gray-700 rounded-lg shadow-xl hidden group-hover:block transition duration-200 py-1 z-50">
              <a :href="`${backendUrl}/company/login`" class="block px-4 py-2 text-sm text-gray-300 hover:bg-gray-700 hover:text-primary-400 transition">Employer Login</a>
              <a :href="`${backendUrl}/company/register`" class="block px-4 py-2 text-sm text-gray-300 hover:bg-gray-700 hover:text-primary-400 transition">Employer Register</a>
              <a :href="`${backendUrl}/company/logout`" class="block px-4 py-2 text-sm text-red-400 hover:bg-gray-800 hover:text-primary-400 transition">Employer Logout</a>
            </div>
          </div>
        </div>

        <!-- Auth Buttons -->
        <div class="hidden md:flex items-center space-x-4">
          <NuxtLink to="/employee/login" class="px-4 py-2 text-primary-400 hover:text-primary-300 font-medium transition">{{ secondaryButtonText || "Login" }}</NuxtLink>
          <NuxtLink to="/employee/register" class="px-6 py-2 bg-gradient-to-r from-primary-600 to-secondary-600 text-white rounded-lg hover:from-primary-500 hover:to-secondary-500 transition transform hover:scale-105 shadow-lg hover:shadow-primary-500/50">{{ buttonText || "Sign Up" }}</NuxtLink>
        </div>

        <!-- Mobile Menu Button -->
        <button @click="toggleMenu" class="md:hidden text-gray-300 hover:text-primary-400" :style="buttonStyle">
          <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path v-if="!isMenuOpen" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            <path v-else stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      <!-- Mobile Menu -->
      <div v-if="isMenuOpen" class="md:hidden mt-4 pb-4 border-t border-gray-700 pt-4">
        <div class="flex flex-col space-y-4">
          <NuxtLink to="/" class="text-gray-300 hover:text-primary-400 font-medium transition">
            Home
          </NuxtLink>
          <NuxtLink to="/jobs" class="text-gray-300 hover:text-primary-400 font-medium transition">
            Jobs
          </NuxtLink>
          <NuxtLink to="/companies" class="text-gray-300 hover:text-primary-400 font-medium transition">
            Companies
          </NuxtLink>
          <NuxtLink to="/about" class="text-gray-300 hover:text-primary-400 font-medium transition">
            About
          </NuxtLink>

          <div class="flex flex-col space-y-2 pt-2 border-t border-gray-700">
            <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider">For Employers</span>
            <a :href="`${backendUrl}/company/login`" class="text-gray-300 hover:text-primary-400 font-medium transition">Employer Login</a>
            <a :href="`${backendUrl}/company/register`" class="text-gray-300 hover:text-primary-400 font-medium transition">Employer Register</a>
              <a :href="`${backendUrl}/company/logout`" class="text-red-400 hover:text-primary-400 font-medium transition">Employer Logout</a>
          </div>

          <div class="flex flex-col space-y-2 pt-4 border-t border-gray-700">
            <NuxtLink to="/employee/login" class="px-4 py-2 text-center text-primary-400 hover:text-primary-300 font-medium transition border border-primary-600 rounded-lg">{{ secondaryButtonText || "Login" }}</NuxtLink>
            <NuxtLink to="/employee/register" class="px-4 py-2 text-center bg-gradient-to-r from-primary-600 to-secondary-600 text-white rounded-lg hover:from-primary-500 hover:to-secondary-500 transition">{{ buttonText || "Sign Up" }}</NuxtLink>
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
  bg_color: '#111827',
  heading_color: '#ffffff',
  button_bg_color: '#4f46e5',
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
