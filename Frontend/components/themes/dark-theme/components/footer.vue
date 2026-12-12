<template>
  <footer
    class="bg-slate-900 text-slate-300 border-t border-slate-800 py-14"
    v-if="isVisible"
    :style="containerStyle"
  >
    <div class="container mx-auto px-4">
      <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-10">
        <div class="col-span-1 md:col-span-2 space-y-4">
          <PortalLogo
            :heading-text="headingText"
            badge-class="w-11 h-11 bg-gradient-to-br from-primary-500 to-secondary-600 rounded-lg flex items-center justify-center shadow-lg shrink-0"
            title-class="text-2xl font-bold text-white"
          />
          <p class="text-slate-400 max-w-md text-sm leading-relaxed" :style="subheadingStyle">
            {{ footerTagline || subheadingText }}
          </p>
          <PortalSocialIcons
            link-class="w-10 h-10 rounded-lg bg-slate-800 text-primary-400 hover:bg-primary-600 hover:text-white flex items-center justify-center transition"
          />
        </div>

        <div>
          <h4 class="text-base font-semibold text-white mb-4">Quick Links</h4>
          <ul class="space-y-2.5 text-sm">
            <li v-for="link in footerQuickLinks" :key="link.to">
              <NuxtLink :to="link.to" class="text-slate-400 hover:text-primary-400 transition">{{
                link.label
              }}</NuxtLink>
            </li>
          </ul>
        </div>

        <div>
          <h4 class="text-base font-semibold text-white mb-4">For Employers</h4>
          <ul class="space-y-2.5 text-sm">
            <li v-for="link in footerEmployerLinks" :key="link.to">
              <NuxtLink :to="link.to" class="text-slate-400 hover:text-primary-400 transition">{{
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
          <NuxtLink to="/pages/privacy" class="text-slate-400 hover:text-primary-400 transition"
            >Privacy Policy</NuxtLink
          >
          <NuxtLink to="/pages/terms" class="text-slate-400 hover:text-primary-400 transition"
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
    subheading_text: 'Empowering careers and connecting top verified talent.',
    copyright_text: 'All rights reserved.',
    bg_color: '#0f172a',
    heading_color: '#ffffff',
    subheading_color: '#94a3b8',
  });

const { companyName, footerTagline, footerQuickLinks, footerEmployerLinks } = usePortalNavigation();
</script>
