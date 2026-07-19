<template>
  <footer class="bg-slate-900 text-slate-300 py-16 font-serif" v-if="isVisible" :style="containerStyle">
    <div class="container mx-auto px-6">
      <div class="grid grid-cols-1 md:grid-cols-4 gap-10 mb-12">
        <!-- Brand -->
        <div class="md:col-span-2">
          <h3 class="text-2xl font-bold text-white mb-6">
            {{ headingText || company?.name || "Job Portal" }}
          </h3>
          <p class="text-slate-400 max-w-sm leading-relaxed mb-6 font-sans" :style="subheadingStyle">
            A classic and refined white-label platform committed to building strong, professional connections between candidates and employers.
          </p>
          <div class="flex space-x-4">
            <!-- Simple clean round icons -->
            <a href="#" class="w-8 h-8 rounded-full bg-slate-800 flex items-center justify-center text-white hover:bg-primary-600 transition">F</a>
            <a href="#" class="w-8 h-8 rounded-full bg-slate-800 flex items-center justify-center text-white hover:bg-primary-600 transition">T</a>
            <a href="#" class="w-8 h-8 rounded-full bg-slate-800 flex items-center justify-center text-white hover:bg-primary-600 transition">L</a>
          </div>
        </div>

        <!-- Links -->
        <div class="font-sans text-sm">
          <h4 class="text-white font-bold mb-6 text-base tracking-wide">Browse</h4>
          <ul class="space-y-3">
            <li><NuxtLink to="/jobs" class="hover:text-white transition">Search Positions</NuxtLink></li>
            <li><NuxtLink to="/companies" class="hover:text-white transition">Hiring Partners</NuxtLink></li>
            <li><NuxtLink to="/about" class="hover:text-white transition">Our Story</NuxtLink></li>
          </ul>
        </div>

        <!-- Employers -->
        <div class="font-sans text-sm">
          <h4 class="text-white font-bold mb-6 text-base tracking-wide">Employers</h4>
          <ul class="space-y-3">
            <li><a :href="`${backendUrl}/company/login`" class="hover:text-white transition">Employer Login</a></li>
            <li><a :href="`${backendUrl}/company/register`" class="hover:text-white transition">Employer Registration</a></li>
            <li><NuxtLink to="/about" class="hover:text-white transition">Business Solutons</NuxtLink></li>
          </ul>
        </div>
      </div>

      <div class="border-t border-slate-800 pt-8 flex flex-col md:flex-row justify-between items-center text-xs text-slate-500 font-sans">
        <p :style="subheadingStyle">&copy; {{ new Date().getFullYear() }} {{ headingText || company?.name || "Job Portal" }}. All rights reserved.</p>
        <div class="flex space-x-6 mt-4 md:mt-0">
          <a href="#" class="hover:text-slate-300 transition">Privacy Policy</a>
          <a href="#" class="hover:text-slate-300 transition">Terms of Service</a>
        </div>
      </div>
    </div>
  </footer>
</template>

<script setup lang="ts">
import { useComponentSettings } from '~/composables/useComponentSettings';

const {isVisible, headingText, subheadingText, textColor, containerStyle, headingStyle, subheadingStyle, buttonStyle, copyrightText} = useComponentSettings('footer', {
  heading_text: 'Footer Title',
  subheading_text: 'Your trusted partner in finding the perfect career opportunity.',
  copyright_text: 'All rights reserved.',
  bg_color: '#f5f5f4',
  heading_color: '#1c1917',
  subheading_color: '#57534e'
});

import { computed } from 'vue';

const { company } = useThemeConfig();

const backendUrl = useBackendUrl();
</script>
