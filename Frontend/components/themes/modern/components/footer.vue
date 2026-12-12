<template>
  <footer class="bg-white border-t border-slate-200 py-14" v-if="isVisible" :style="containerStyle">
    <div class="container mx-auto px-4">
      <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-10">
        <div class="col-span-1 md:col-span-2 space-y-4">
          <PortalLogo :heading-text="headingText" title-class="text-xl font-bold text-slate-900" />
          <p class="text-slate-600 max-w-md text-sm" :style="subheadingStyle">
            {{ footerTagline || subheadingText }}
          </p>
          <PortalSocialIcons />
        </div>

        <div>
          <h4 class="text-sm font-bold uppercase tracking-wider text-slate-900 mb-4">Explore</h4>
          <ul class="space-y-2 text-sm">
            <li v-for="link in footerQuickLinks" :key="link.to">
              <NuxtLink :to="link.to" class="text-slate-600 hover:text-primary-600 transition">{{
                link.label
              }}</NuxtLink>
            </li>
          </ul>
        </div>

        <div>
          <h4 class="text-sm font-bold uppercase tracking-wider text-slate-900 mb-4">Recruiting</h4>
          <ul class="space-y-2 text-sm">
            <li v-for="link in footerEmployerLinks" :key="link.to">
              <NuxtLink :to="link.to" class="text-slate-600 hover:text-primary-600 transition">{{
                link.label
              }}</NuxtLink>
            </li>
          </ul>
        </div>
      </div>

      <div
        class="pt-8 border-t border-slate-100 flex flex-col md:flex-row justify-between items-center gap-4"
      >
        <p class="text-slate-500 text-sm" :style="subheadingStyle">
          &copy; {{ new Date().getFullYear() }} {{ companyName }}.
          {{ copyrightText || 'All rights reserved.' }}
        </p>
        <div class="flex space-x-6 text-sm">
          <NuxtLink to="/pages/privacy" class="text-slate-500 hover:text-primary-600 transition"
            >Privacy Policy</NuxtLink
          >
          <NuxtLink to="/pages/terms" class="text-slate-500 hover:text-primary-600 transition"
            >Terms of Service</NuxtLink
          >
        </div>
      </div>
    </div>
  </footer>
</template>

<script setup lang="ts">
import { useComponentSettings } from '~/composables/useComponentSettings';

const { isVisible, headingText, subheadingText, containerStyle, subheadingStyle, copyrightText } =
  useComponentSettings('footer', {
    heading_text: 'Footer Title',
    subheading_text: 'Your trusted partner in finding the perfect career opportunity.',
    copyright_text: 'All rights reserved.',
    bg_color: '#ffffff',
    heading_color: '#0f172a',
    subheading_color: '#475569',
  });

const { companyName, footerTagline, footerQuickLinks, footerEmployerLinks } = usePortalNavigation();
</script>
