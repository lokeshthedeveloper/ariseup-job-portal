<template>
  <footer
    class="bg-gray-50 border-t border-gray-200 py-12"
    v-if="isVisible"
    :style="containerStyle"
  >
    <div class="container mx-auto px-4">
      <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-8">
        <div class="col-span-1 md:col-span-2 space-y-4">
          <PortalLogo :heading-text="headingText" title-class="text-xl font-bold text-gray-800" />
          <p class="text-gray-600 max-w-md text-sm" :style="subheadingStyle">
            {{ footerTagline || subheadingText }}
          </p>
          <PortalSocialIcons />
        </div>

        <div>
          <h4 class="text-base font-semibold text-gray-800 mb-4">Quick Links</h4>
          <ul class="space-y-2 text-sm">
            <li v-for="link in footerQuickLinks" :key="link.to">
              <NuxtLink :to="link.to" class="text-gray-600 hover:text-primary-600 transition">{{
                link.label
              }}</NuxtLink>
            </li>
          </ul>
        </div>

        <div>
          <h4 class="text-base font-semibold text-gray-800 mb-4">For Employers</h4>
          <ul class="space-y-2 text-sm">
            <li v-for="link in footerEmployerLinks" :key="link.to">
              <NuxtLink :to="link.to" class="text-gray-600 hover:text-primary-600 transition">{{
                link.label
              }}</NuxtLink>
            </li>
          </ul>
        </div>
      </div>

      <div
        class="pt-8 border-t border-gray-200 flex flex-col md:flex-row justify-between items-center gap-4"
      >
        <p class="text-gray-600 text-sm" :style="subheadingStyle">
          &copy; {{ new Date().getFullYear() }} {{ companyName }}.
          {{ copyrightText || 'All rights reserved.' }}
        </p>
        <div class="flex space-x-6 text-sm">
          <NuxtLink to="/pages/privacy" class="text-gray-600 hover:text-primary-600 transition"
            >Privacy Policy</NuxtLink
          >
          <NuxtLink to="/pages/terms" class="text-gray-600 hover:text-primary-600 transition"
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
    bg_color: '#f9fafb',
    heading_color: '#111827',
    subheading_color: '#4b5563',
  });

const { companyName, footerTagline, footerQuickLinks, footerEmployerLinks } = usePortalNavigation();
</script>
