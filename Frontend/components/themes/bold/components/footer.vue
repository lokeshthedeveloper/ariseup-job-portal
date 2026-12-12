<template>
  <footer
    class="bg-white text-slate-800 border-t-4 border-primary-500 py-14"
    v-if="isVisible"
    :style="containerStyle"
  >
    <div class="container mx-auto px-4">
      <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-10">
        <div class="md:col-span-2 space-y-5">
          <PortalLogo
            :heading-text="headingText"
            badge-class="w-10 h-10 bg-primary-500 border-4 border-secondary-500 rounded-none flex items-center justify-center shrink-0"
            title-class="text-2xl font-black uppercase tracking-wider text-slate-900"
          />
          <p
            class="text-slate-600 max-w-sm leading-relaxed font-medium text-sm"
            :style="subheadingStyle"
          >
            {{ footerTagline || subheadingText }}
          </p>
          <PortalSocialIcons
            link-class="w-10 h-10 bg-slate-50 border-4 border-slate-900 rounded-none flex items-center justify-center text-slate-900 font-black hover:bg-slate-900 hover:text-white transition shadow-[3px_3px_0px_0px_rgba(var(--color-secondary-500),1)]"
          />
        </div>

        <div class="font-bold uppercase text-xs tracking-wide">
          <h4 class="text-primary-700 mb-4 font-black tracking-widest text-sm">Explore</h4>
          <ul class="space-y-2.5">
            <li v-for="link in footerQuickLinks" :key="link.to">
              <NuxtLink :to="link.to" class="hover:text-primary-600 transition">{{
                link.label
              }}</NuxtLink>
            </li>
          </ul>
        </div>

        <div class="font-bold uppercase text-xs tracking-wide">
          <h4 class="text-primary-700 mb-4 font-black tracking-widest text-sm">Employers</h4>
          <ul class="space-y-2.5">
            <li v-for="link in footerEmployerLinks" :key="link.to">
              <NuxtLink :to="link.to" class="hover:text-primary-600 transition">{{
                link.label
              }}</NuxtLink>
            </li>
          </ul>
        </div>
      </div>

      <div
        class="border-t-2 border-slate-100 pt-8 flex flex-col md:flex-row justify-between items-center gap-4 text-xs text-slate-500 font-bold uppercase tracking-wider"
      >
        <p :style="subheadingStyle">
          &copy; {{ new Date().getFullYear() }} {{ companyName }}.
          {{ copyrightText || 'All rights reserved.' }}
        </p>
        <div class="flex space-x-6">
          <NuxtLink to="/pages/privacy" class="hover:text-slate-800 transition"
            >Privacy Policy</NuxtLink
          >
          <NuxtLink to="/pages/terms" class="hover:text-slate-800 transition"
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
    subheading_text: 'Connecting ambitious professionals with forward-thinking employers.',
    copyright_text: 'All rights reserved.',
    bg_color: '#ffffff',
    heading_color: '#0f172a',
    subheading_color: '#334155',
  });

const { companyName, footerTagline, footerQuickLinks, footerEmployerLinks } = usePortalNavigation();
</script>
