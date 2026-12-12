<template>
  <footer
    class="bg-stone-50 text-stone-700 border-t border-stone-200 py-14 font-serif"
    v-if="isVisible"
    :style="containerStyle"
  >
    <div class="container mx-auto px-6">
      <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-10">
        <div class="md:col-span-2 space-y-4">
          <PortalLogo
            :heading-text="headingText"
            badge-class="w-10 h-10 bg-primary-900 rounded-full flex items-center justify-center shrink-0"
            title-class="text-2xl font-bold text-primary-900"
          />
          <p
            class="text-stone-600 max-w-md text-sm font-sans leading-relaxed"
            :style="subheadingStyle"
          >
            {{ footerTagline || subheadingText }}
          </p>
          <PortalSocialIcons
            link-class="w-9 h-9 rounded-full border border-stone-300 text-stone-700 hover:bg-primary-900 hover:text-white flex items-center justify-center transition font-sans"
          />
        </div>

        <div class="font-sans">
          <h4 class="text-sm font-bold uppercase tracking-wider text-primary-900 mb-4">
            Quick Links
          </h4>
          <ul class="space-y-2 text-sm">
            <li v-for="link in footerQuickLinks" :key="link.to">
              <NuxtLink :to="link.to" class="text-stone-600 hover:text-primary-900 transition">{{
                link.label
              }}</NuxtLink>
            </li>
          </ul>
        </div>

        <div class="font-sans">
          <h4 class="text-sm font-bold uppercase tracking-wider text-primary-900 mb-4">
            Business Solutions
          </h4>
          <ul class="space-y-2 text-sm">
            <li v-for="link in footerEmployerLinks" :key="link.to">
              <NuxtLink :to="link.to" class="text-stone-600 hover:text-primary-900 transition">{{
                link.label
              }}</NuxtLink>
            </li>
          </ul>
        </div>
      </div>

      <div
        class="pt-8 border-t border-stone-200 flex flex-col md:flex-row justify-between items-center gap-4 font-sans text-sm"
      >
        <p class="text-stone-500" :style="subheadingStyle">
          &copy; {{ new Date().getFullYear() }} {{ companyName }}.
          {{ copyrightText || 'All rights reserved.' }}
        </p>
        <div class="flex space-x-6">
          <NuxtLink to="/pages/privacy" class="text-stone-500 hover:text-primary-900 transition"
            >Privacy Policy</NuxtLink
          >
          <NuxtLink to="/pages/terms" class="text-stone-500 hover:text-primary-900 transition"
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
    subheading_text: 'Trusted career connections built on professionalism and results.',
    copyright_text: 'All rights reserved.',
    bg_color: '#fafaf9',
    heading_color: '#1c1917',
    subheading_color: '#57534e',
  });

const { companyName, footerTagline, footerQuickLinks, footerEmployerLinks } = usePortalNavigation();
</script>
