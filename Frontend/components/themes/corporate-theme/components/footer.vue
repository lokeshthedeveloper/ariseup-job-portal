<template>
  <footer
    class="bg-slate-900 text-slate-300 border-t border-slate-800 py-14"
    v-if="isVisible"
    :style="containerStyle"
  >
    <div class="container mx-auto px-4">
      <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-10">
        <div class="col-span-1 md:col-span-2 space-y-4">
          <PortalLogo :heading-text="headingText" title-class="text-xl font-bold text-white" />
          <p class="text-slate-400 max-w-md text-sm" :style="subheadingStyle">
            {{ footerTagline || subheadingText }}
          </p>
          <PortalSocialIcons
            link-class="w-9 h-9 rounded-md bg-slate-800 text-slate-200 hover:bg-primary-600 hover:text-white flex items-center justify-center transition"
          />
        </div>

        <div>
          <h4 class="text-base font-semibold text-white mb-4">Quick Links</h4>
          <ul class="space-y-2 text-sm">
            <li v-for="link in footerQuickLinks" :key="link.to">
              <NuxtLink :to="link.to" class="text-slate-400 hover:text-white transition">{{
                link.label
              }}</NuxtLink>
            </li>
          </ul>
        </div>

        <div>
          <h4 class="text-base font-semibold text-white mb-4">Enterprise</h4>
          <ul class="space-y-2 text-sm">
            <li v-for="link in footerEmployerLinks" :key="link.to">
              <NuxtLink :to="link.to" class="text-slate-400 hover:text-white transition">{{
                link.label
              }}</NuxtLink>
            </li>
          </ul>
        </div>
      </div>

      <div
        class="pt-8 border-t border-slate-800 flex flex-col md:flex-row justify-between items-center gap-4"
      >
        <p class="text-slate-400 text-sm" :style="subheadingStyle">
          &copy; {{ new Date().getFullYear() }} {{ companyName }}.
          {{ copyrightText || 'All rights reserved.' }}
        </p>
        <div class="flex space-x-6 text-sm">
          <NuxtLink to="/pages/privacy" class="text-slate-400 hover:text-white transition"
            >Privacy Policy</NuxtLink
          >
          <NuxtLink to="/pages/terms" class="text-slate-400 hover:text-white transition"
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
    subheading_text: 'Enterprise recruitment solutions designed for modern organizations.',
    copyright_text: 'All rights reserved.',
    bg_color: '#0f172a',
    heading_color: '#ffffff',
    subheading_color: '#94a3b8',
  });

const { companyName, footerTagline, footerQuickLinks, footerEmployerLinks } = usePortalNavigation();
</script>
