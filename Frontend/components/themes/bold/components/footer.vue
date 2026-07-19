<template>
  <footer class="bg-white text-slate-800 border-t-4 border-primary-500 py-16" v-if="isVisible" :style="containerStyle">
    <div class="container mx-auto px-4">
      <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-12">
        <!-- Brand -->
        <div class="md:col-span-2">
          <h3 class="text-3xl font-black uppercase tracking-wider mb-6 text-slate-900">
            {{ headingText || company?.name || "Job Portal" }}
          </h3>
          <p class="text-slate-600 max-w-sm leading-relaxed mb-6 font-medium" :style="subheadingStyle">
            The loudest and fastest platform to find your next professional challenge or recruit top talent. No fluff, just opportunities.
          </p>
          <div class="flex space-x-3">
            <a href="#" class="w-10 h-10 bg-slate-50 border-4 border-slate-900 rounded-none flex items-center justify-center text-slate-900 font-black hover:bg-slate-900 hover:text-white hover:translate-x-[3px] hover:translate-y-[3px] transition shadow-[3px_3px_0px_0px_rgba(var(--color-secondary-500),1)] hover:shadow-none">F</a>
            <a href="#" class="w-10 h-10 bg-slate-50 border-4 border-slate-900 rounded-none flex items-center justify-center text-slate-900 font-black hover:bg-slate-900 hover:text-white hover:translate-x-[3px] hover:translate-y-[3px] transition shadow-[3px_3px_0px_0px_rgba(var(--color-secondary-500),1)] hover:shadow-none">T</a>
            <a href="#" class="w-10 h-10 bg-slate-50 border-4 border-slate-900 rounded-none flex items-center justify-center text-slate-900 font-black hover:bg-slate-900 hover:text-white hover:translate-x-[3px] hover:translate-y-[3px] transition shadow-[3px_3px_0px_0px_rgba(var(--color-secondary-500),1)] hover:shadow-none">L</a>
          </div>
        </div>

        <!-- Links -->
        <div class="font-bold uppercase text-sm tracking-wide">
          <h4 class="text-primary-700 mb-6 font-black tracking-widest text-base">Explore</h4>
          <ul class="space-y-3">
            <li><NuxtLink to="/jobs" class="hover:text-primary-600 transition">Browse Jobs</NuxtLink></li>
            <li><NuxtLink to="/companies" class="hover:text-primary-600 transition">Companies</NuxtLink></li>
            <li><NuxtLink to="/about" class="hover:text-primary-600 transition">About Us</NuxtLink></li>
          </ul>
        </div>

        <!-- Employers -->
        <div class="font-bold uppercase text-sm tracking-wide">
          <h4 class="text-primary-700 mb-6 font-black tracking-widest text-base">Employers</h4>
          <ul class="space-y-3">
            <li><a :href="`${backendUrl}/company/login`" class="hover:text-primary-600 transition">Employer Login</a></li>
            <li><a :href="`${backendUrl}/company/register`" class="hover:text-primary-600 transition">Employer Register</a></li>
            <li><NuxtLink to="/about" class="hover:text-primary-600 transition">Pricing Plans</NuxtLink></li>
          </ul>
        </div>
      </div>

      <div class="border-t-2 border-slate-100 pt-8 flex flex-col md:flex-row justify-between items-center text-sm text-slate-500 font-bold uppercase tracking-wider">
        <p :style="subheadingStyle">&copy; {{ new Date().getFullYear() }} {{ headingText || company?.name || "Job Portal" }}. All rights reserved.</p>
        <div class="flex space-x-6 mt-4 md:mt-0">
          <a href="#" class="hover:text-slate-800 transition">Privacy Policy</a>
          <a href="#" class="hover:text-slate-800 transition">Terms of Service</a>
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
  bg_color: '#ffffff',
  heading_color: '#0f172a',
  subheading_color: '#334155'
});

import { computed } from 'vue';

const { company } = useThemeConfig();

const backendUrl = useBackendUrl();
</script>
