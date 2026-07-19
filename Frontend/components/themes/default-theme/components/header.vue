<template>
  <header class="bg-white shadow-md sticky top-0 z-50" v-if="isVisible" :style="containerStyle">
    <nav class="container mx-auto px-4 py-4">
      <div class="flex items-center justify-between">
        <!-- Logo -->
        <div class="flex items-center space-x-3">
          <div class="w-10 h-10 bg-gradient-to-br from-primary-500 to-primary-700 rounded-lg flex items-center justify-center">
            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
            </svg>
          </div>
          <NuxtLink to="/" class="text-2xl font-bold text-gray-800 hover:text-primary-600 transition">
            {{ headingText || company?.name || "Job Portal" }}
          </NuxtLink>
        </div>

        <!-- Desktop Navigation -->
        <div class="hidden md:flex items-center space-x-8">
          <NuxtLink to="/" class="text-gray-700 hover:text-primary-600 font-medium transition">
            Home
          </NuxtLink>
          <NuxtLink to="/jobs" class="text-gray-700 hover:text-primary-600 font-medium transition">
            Jobs
          </NuxtLink>
          <NuxtLink to="/companies" class="text-gray-700 hover:text-primary-600 font-medium transition">
            Companies
          </NuxtLink>
          <NuxtLink to="/about" class="text-gray-700 hover:text-primary-600 font-medium transition">
            About
          </NuxtLink>
          
          <!-- Employers Dropdown -->
          <div class="relative group">
            <button class="flex items-center gap-1 text-gray-700 hover:text-primary-600 font-medium transition focus:outline-none" :style="buttonStyle">
              <span>Employers</span>
              <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
              </svg>
            </button>
            <div class="absolute left-0 mt-2 w-48 bg-white border border-gray-100 rounded-lg shadow-lg hidden group-hover:block transition duration-200 py-1 z-50">
              <a :href="`${backendUrl}/company/login`" class="block px-4 py-2 text-sm text-gray-700 hover:bg-primary-50 hover:text-primary-600 transition">Employer Login</a>
              <a :href="`${backendUrl}/company/register`" class="block px-4 py-2 text-sm text-gray-700 hover:bg-primary-50 hover:text-primary-600 transition">Employer Register</a>
              <a :href="`${backendUrl}/company/logout`" class="block px-4 py-2 text-sm text-red-600 hover:bg-red-50 hover:text-red-700 transition">Employer Logout</a>
            </div>
          </div>
        </div>

        <!-- Auth Buttons -->
        <div class="hidden md:flex items-center space-x-4">
          <NuxtLink to="/employee/login" class="px-4 py-2 text-primary-600 hover:text-primary-700 font-medium transition">{{ secondaryButtonText || "Login" }}</NuxtLink>
          <NuxtLink to="/employee/register" class="px-6 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition transform hover:scale-105 shadow-md">{{ buttonText || "Sign Up" }}</NuxtLink>
        </div>

        <!-- Mobile Menu Button -->
        <button @click="toggleMenu" class="md:hidden text-gray-700 hover:text-primary-600" :style="buttonStyle">
          <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path v-if="!isMenuOpen" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            <path v-else stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      <!-- Mobile Menu -->
      <div v-if="isMenuOpen" class="md:hidden mt-4 pb-4 border-t border-gray-200 pt-4">
        <div class="flex flex-col space-y-4">
          <NuxtLink to="/" class="text-gray-700 hover:text-primary-600 font-medium transition">
            Home
          </NuxtLink>
          <NuxtLink to="/jobs" class="text-gray-700 hover:text-primary-600 font-medium transition">
            Jobs
          </NuxtLink>
          <NuxtLink to="/companies" class="text-gray-700 hover:text-primary-600 font-medium transition">
            Companies
          </NuxtLink>
          <NuxtLink to="/about" class="text-gray-700 hover:text-primary-600 font-medium transition">
            About
          </NuxtLink>

          <div class="flex flex-col space-y-2 pt-2 border-t border-gray-100">
            <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">For Employers</span>
            <a :href="`${backendUrl}/company/login`" class="text-gray-700 hover:text-primary-600 font-medium transition">Employer Login</a>
            <a :href="`${backendUrl}/company/register`" class="text-gray-700 hover:text-primary-600 font-medium transition">Employer Register</a>
              <a :href="`${backendUrl}/company/logout`" class="text-red-600 hover:text-red-700 font-medium transition">Employer Logout</a>
          </div>

          <div class="flex flex-col space-y-2 pt-4 border-t border-gray-200">
            <NuxtLink to="/employee/login" class="px-4 py-2 text-center text-primary-600 hover:text-primary-700 font-medium transition border border-primary-600 rounded-lg">{{ secondaryButtonText || "Login" }}</NuxtLink>
            <NuxtLink to="/employee/register" class="px-4 py-2 text-center bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition">{{ buttonText || "Sign Up" }}</NuxtLink>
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
  heading_color: '#111827',
  button_bg_color: '#2563eb',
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
