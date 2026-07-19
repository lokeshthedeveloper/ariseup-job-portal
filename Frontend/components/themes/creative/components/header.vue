<template>
  <header class="bg-white shadow-md sticky top-0 z-50" v-if="isVisible" :style="containerStyle">
    <div class="container mx-auto px-4">
      <div class="flex items-center justify-between h-20">
        <!-- Logo -->
        <div class="logo">
          <NuxtLink to="/" class="flex items-center space-x-3">
            <img
              v-if="company?.logo"
              :src="company.logo"
              :alt="company.name"
              class="h-10 w-auto"
            />
            <span v-else class="text-2xl font-bold text-primary-600">
              {{ company?.name || "JobStock" }}
            </span>
          </NuxtLink>
        </div>

        <!-- Navigation -->
        <nav class="hidden md:flex items-center space-x-8">
          <NuxtLink to="/" class="text-gray-700 hover:text-primary-600 font-medium transition-colors duration-200">Home</NuxtLink>
          <NuxtLink
            v-if="hasComponent('jobs-listing')"
            to="/jobs"
            class="text-gray-700 hover:text-primary-600 font-medium transition-colors duration-200"
          >
            Jobs
          </NuxtLink>

          <!-- Employers Dropdown Section -->
          <div class="relative group">
            <button class="flex items-center gap-1 text-gray-700 hover:text-primary-600 font-medium transition-colors duration-200 focus:outline-none" :style="buttonStyle">
              <span>Employers</span>
              <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
              </svg>
            </button>
            <div class="absolute left-0 mt-2 w-48 bg-white border border-gray-100 rounded-md shadow-lg hidden group-hover:block transition duration-200 py-1 z-50">
              <a :href="`${backendUrl}/company/login`" class="block px-4 py-2.5 text-sm text-gray-700 hover:bg-primary-50 hover:text-primary-600 transition">Employer Login</a>
              <a :href="`${backendUrl}/company/register`" class="block px-4 py-2.5 text-sm text-gray-700 hover:bg-primary-50 hover:text-primary-600 transition">Employer Register</a>
              <a :href="`${backendUrl}/company/logout`" class="block px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 hover:text-red-700 transition">Employer Logout</a>
            </div>
          </div>

          <NuxtLink v-if="hasComponent('blog')" to="/blog" class="text-gray-700 hover:text-primary-600 font-medium transition-colors duration-200">
            Blog
          </NuxtLink>
          <NuxtLink to="/about" class="text-gray-700 hover:text-primary-600 font-medium transition-colors duration-200">About</NuxtLink>
          <NuxtLink to="/contact" class="text-gray-700 hover:text-primary-600 font-medium transition-colors duration-200">Contact</NuxtLink>
        </nav>

        <!-- CTA Button -->
        <div class="hidden md:flex items-center space-x-3">
          <NuxtLink to="/employee/login" class="border border-primary-200 text-primary-700 px-5 py-2 rounded-lg hover:border-primary-300 hover:bg-primary-50 transition-colors duration-200">{{ secondaryButtonText || "Login" }}</NuxtLink>
          <NuxtLink to="/employee/register" class="bg-primary-600 text-white px-6 py-2 rounded-lg hover:bg-primary-700 transition-colors duration-200">{{ buttonText || "Sign Up" }}</NuxtLink>
        </div>

        <!-- Mobile Menu Button -->
        <button @click="mobileMenuOpen = !mobileMenuOpen" class="md:hidden p-2" :style="buttonStyle">
          <svg
            class="w-6 h-6"
            fill="none"
            stroke="currentColor"
            viewBox="0 0 24 24"
          >
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              d="M4 6h16M4 12h16M4 18h16"
            />
          </svg>
        </button>
      </div>

      <!-- Mobile Menu -->
      <div v-show="mobileMenuOpen" class="md:hidden py-4">
        <nav class="flex flex-col space-y-4">
          <NuxtLink to="/" class="text-gray-700 hover:text-primary-600 font-medium py-2">Home</NuxtLink>
          <NuxtLink
            v-if="hasComponent('jobs-listing')"
            to="/jobs"
            class="text-gray-700 hover:text-primary-600 font-medium py-2"
          >
            Jobs
          </NuxtLink>
          
          <div class="flex flex-col space-y-2 py-2 border-y border-gray-100 my-2">
            <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">For Employers</span>
            <a :href="`${backendUrl}/company/login`" class="text-gray-700 hover:text-primary-600 font-medium py-1">Employer Login</a>
            <a :href="`${backendUrl}/company/register`" class="text-gray-700 hover:text-primary-600 font-medium py-1">Employer Register</a>
              <a :href="`${backendUrl}/company/logout`" class="text-red-600 hover:text-red-700 font-medium py-1">Employer Logout</a>
          </div>

          <NuxtLink
            v-if="hasComponent('blog')"
            to="/blog"
            class="text-gray-700 hover:text-primary-600 font-medium py-2"
          >
            Blog
          </NuxtLink>
          <NuxtLink to="/about" class="text-gray-700 hover:text-primary-600 font-medium py-2">About</NuxtLink>
          <NuxtLink to="/contact" class="text-gray-700 hover:text-primary-600 font-medium py-2">Contact</NuxtLink>
          <NuxtLink to="/employee/login" class="border border-primary-200 text-primary-700 px-5 py-2 rounded-lg hover:border-primary-300 hover:bg-primary-50 transition-colors duration-200 mt-4 text-center">{{ secondaryButtonText || "Login" }}</NuxtLink>
          <NuxtLink to="/employee/register" class="bg-primary-600 text-white px-6 py-2 rounded-lg hover:bg-primary-700 transition-colors duration-200 text-center">{{ buttonText || "Sign Up" }}</NuxtLink>
        </nav>
      </div>
    </div>
  </header>
</template>

<script setup lang="ts">
import { useComponentSettings } from '~/composables/useComponentSettings';

const {isVisible, headingText, buttonText, textColor, containerStyle, headingStyle, subheadingStyle, buttonStyle, secondaryButtonText} = useComponentSettings('header', {
  heading_text: 'Company Portal',
  button_text: 'Get Started',
  secondary_button_text: 'Login',
  bg_color: '#ffffff',
  heading_color: '#581c87',
  button_bg_color: '#9333ea',
  button_text_color: '#ffffff'
});

import { ref, computed } from 'vue';

const { company, hasComponent } = useThemeConfig();
const mobileMenuOpen = ref(false);

const backendUrl = useBackendUrl();
</script>
