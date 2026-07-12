<template>
  <footer class="bg-black text-white border-t-4 border-white py-16">
    <div class="container mx-auto px-4">
      <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-12">
        <!-- Brand -->
        <div class="md:col-span-2">
          <h3 class="text-3xl font-black uppercase tracking-wider mb-6">
            {{ company?.name || 'Job Portal' }}
          </h3>
          <p class="text-gray-400 max-w-sm leading-relaxed mb-6 font-medium">
            The loudest and fastest platform to find your next professional challenge or recruit top talent. No fluff, just opportunities.
          </p>
          <div class="flex space-x-3">
            <a href="#" class="w-10 h-10 bg-orange-500 border-2 border-white rounded-none flex items-center justify-center text-black hover:bg-white hover:translate-x-[2px] hover:translate-y-[2px] transition shadow-[2px_2px_0px_0px_rgba(255,255,255,1)]">F</a>
            <a href="#" class="w-10 h-10 bg-orange-500 border-2 border-white rounded-none flex items-center justify-center text-black hover:bg-white hover:translate-x-[2px] hover:translate-y-[2px] transition shadow-[2px_2px_0px_0px_rgba(255,255,255,1)]">T</a>
            <a href="#" class="w-10 h-10 bg-orange-500 border-2 border-white rounded-none flex items-center justify-center text-black hover:bg-white hover:translate-x-[2px] hover:translate-y-[2px] transition shadow-[2px_2px_0px_0px_rgba(255,255,255,1)]">L</a>
          </div>
        </div>

        <!-- Links -->
        <div class="font-bold uppercase text-sm tracking-wide">
          <h4 class="text-orange-500 mb-6 font-black tracking-widest text-base">Explore</h4>
          <ul class="space-y-3">
            <li><NuxtLink to="/jobs" class="hover:text-orange-500 transition">Browse Jobs</NuxtLink></li>
            <li><NuxtLink to="/companies" class="hover:text-orange-500 transition">Companies</NuxtLink></li>
            <li><NuxtLink to="/about" class="hover:text-orange-500 transition">About Us</NuxtLink></li>
          </ul>
        </div>

        <!-- Employers -->
        <div class="font-bold uppercase text-sm tracking-wide">
          <h4 class="text-orange-500 mb-6 font-black tracking-widest text-base">Employers</h4>
          <ul class="space-y-3">
            <li><a :href="`${backendUrl}/company/login`" class="hover:text-orange-500 transition">Employer Login</a></li>
            <li><a :href="`${backendUrl}/company/register`" class="hover:text-orange-500 transition">Employer Register</a></li>
            <li><NuxtLink to="/about" class="hover:text-orange-500 transition">Pricing Plans</NuxtLink></li>
          </ul>
        </div>
      </div>

      <div class="border-t-2 border-white/20 pt-8 flex flex-col md:flex-row justify-between items-center text-sm text-gray-500 font-bold uppercase tracking-wider">
        <p>&copy; {{ new Date().getFullYear() }} {{ company?.name || 'Job Portal' }}. All rights reserved.</p>
        <div class="flex space-x-6 mt-4 md:mt-0">
          <a href="#" class="hover:text-white transition">Privacy Policy</a>
          <a href="#" class="hover:text-white transition">Terms of Service</a>
        </div>
      </div>
    </div>
  </footer>
</template>

<script setup lang="ts">
import { computed } from 'vue';

const { company } = useThemeConfig();

const backendUrl = computed(() => {
  if (import.meta.client) {
    const host = window.location.hostname;
    return host === 'localhost' || host === '127.0.0.1' ? 'http://localhost:8000' : `${window.location.protocol}//${host}:8000`;
  }
  return 'http://localhost:8000';
});
</script>
