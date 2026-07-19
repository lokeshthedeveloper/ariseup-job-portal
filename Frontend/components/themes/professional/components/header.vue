<template>
  <header class="bg-white shadow sticky top-0 z-50" v-if="isVisible" :style="containerStyle">
    <div class="bg-gray-50 border-b border-gray-200">
      <div class="container mx-auto px-4">
        <div class="flex justify-between items-center h-10 text-sm">
          <div class="flex items-center space-x-6 text-gray-600">
            <span v-if="company?.company_email">
              <i class="mr-1">📧</i> {{ company.company_email }}
            </span>
            <span v-if="company?.website">
              <i class="mr-1">🌐</i> {{ company.website }}
            </span>
          </div>
          <div class="flex items-center space-x-4">
            <NuxtLink to="/employee/login" class="text-gray-600 hover:text-gray-900"
              >{{ secondaryButtonText || "Login" }}</NuxtLink
            >
            <NuxtLink to="/employee/register" class="text-gray-600 hover:text-gray-900"
              >{{ buttonText || "Register" }}</NuxtLink
            >
          </div>
        </div>
      </div>
    </div>

    <div class="bg-white">
      <div class="container mx-auto px-4">
        <div class="flex items-center justify-between h-24">
          <!-- Logo -->
          <div class="logo">
            <NuxtLink to="/" class="flex items-center space-x-3">
              <img
                v-if="company?.logo"
                :src="company.logo"
                :alt="company.name"
                class="h-12 w-auto"
              />
              <span v-else class="text-3xl font-bold text-gray-900">
                {{ company?.name || "Professional" }}
              </span>
            </NuxtLink>
          </div>

          <!-- Navigation -->
          <nav class="hidden lg:flex items-center space-x-10">
            <NuxtLink to="/" class="text-gray-700 hover:text-primary-600 font-medium transition-colors duration-200 text-base">Home</NuxtLink>
            <NuxtLink
              v-if="hasComponent('jobs-listing')"
              to="/jobs"
              class="text-gray-700 hover:text-primary-600 font-medium transition-colors duration-200 text-base"
            >
              Find Jobs
            </NuxtLink>
            
            <!-- Employers Dropdown Section -->
            <div class="relative group">
              <button class="flex items-center gap-1 text-gray-700 hover:text-primary-600 font-medium transition-colors duration-200 text-base focus:outline-none" :style="buttonStyle">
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

            <NuxtLink v-if="hasComponent('blog')" to="/blog" class="text-gray-700 hover:text-primary-600 font-medium transition-colors duration-200 text-base">
              Resources
            </NuxtLink>
            <NuxtLink to="/contact" class="text-gray-700 hover:text-primary-600 font-medium transition-colors duration-200 text-base">Contact</NuxtLink>
          </nav>

          <!-- Actions -->
          <div class="hidden lg:flex items-center space-x-4">
            <NuxtLink to="/post-job" class="border-2 border-primary-600 text-primary-600 px-6 py-2.5 rounded-md hover:bg-primary-50 transition-all duration-200 font-medium"> Post Job </NuxtLink>
            <NuxtLink to="/submit-resume" class="bg-primary-600 text-white px-6 py-2.5 rounded-md hover:bg-primary-700 transition-colors duration-200 font-medium shadow-md">
              Submit Resume
            </NuxtLink>
          </div>

          <!-- Mobile Menu Button -->
          <button
            @click="mobileMenuOpen = !mobileMenuOpen"
            class="lg:hidden p-2"
           :style="buttonStyle">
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
                :d="
                  mobileMenuOpen
                    ? 'M6 18L18 6M6 6l12 12'
                    : 'M4 6h16M4 12h16M4 18h16'
                "
              />
            </svg>
          </button>
        </div>
      </div>
    </div>

    <!-- Mobile Menu -->
    <div v-show="mobileMenuOpen" class="bg-white border-t shadow-lg lg:hidden">
      <div class="container mx-auto px-4 py-6">
        <nav class="flex flex-col space-y-4">
          <NuxtLink to="/" class="text-gray-700 hover:text-primary-600 font-medium py-2">Home</NuxtLink>
          <NuxtLink
            v-if="hasComponent('jobs-listing')"
            to="/jobs"
            class="text-gray-700 hover:text-primary-600 font-medium py-2"
          >
            Find Jobs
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
            Resources
          </NuxtLink>
          <NuxtLink to="/contact" class="text-gray-700 hover:text-primary-600 font-medium py-2">Contact</NuxtLink>
          <div class="flex flex-col space-y-3 pt-4 border-t">
            <NuxtLink to="/post-job" class="border-2 border-primary-600 text-primary-600 px-6 py-2.5 rounded-md hover:bg-primary-50 transition-all duration-200 font-medium text-center">
              Post Job
            </NuxtLink>
            <NuxtLink to="/submit-resume" class="bg-primary-600 text-white px-6 py-2.5 rounded-md hover:bg-primary-700 transition-colors duration-200 font-medium shadow-md text-center">
              Submit Resume
            </NuxtLink>
          </div>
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
  heading_color: '#111827',
  button_bg_color: '#2563eb',
  button_text_color: '#ffffff'
});

import { ref, computed } from 'vue';

const { company, hasComponent } = useThemeConfig();
const mobileMenuOpen = ref(false);

const backendUrl = useBackendUrl();
</script>
