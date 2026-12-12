<template>
  <footer
    class="bg-purple-950 text-purple-100 py-14 border-t border-purple-900"
    v-if="isVisible"
    :style="containerStyle"
  >
    <div class="container mx-auto px-4">
      <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-10">
        <div class="md:col-span-2 space-y-4">
          <PortalLogo
            :heading-text="headingText"
            badge-class="w-10 h-10 bg-gradient-to-br from-purple-500 to-fuchsia-500 rounded-2xl flex items-center justify-center shrink-0"
            title-class="text-xl font-extrabold text-white"
          />
          <p class="text-purple-200 max-w-md text-sm" :style="subheadingStyle">
            {{ footerTagline || subheadingText }}
          </p>
          <PortalSocialIcons
            link-class="w-9 h-9 rounded-xl bg-purple-900 text-purple-200 hover:bg-purple-700 hover:text-white flex items-center justify-center transition"
          />
        </div>

        <div>
          <h4 class="text-white font-semibold mb-4">Quick Links</h4>
          <ul class="space-y-2 text-sm">
            <li v-for="link in footerQuickLinks" :key="link.to">
              <NuxtLink :to="link.to" class="text-purple-200 hover:text-white transition">{{
                link.label
              }}</NuxtLink>
            </li>
          </ul>
        </div>

        <div>
          <h4 class="text-white font-semibold mb-4">For Employers &amp; Contact</h4>
          <ul class="space-y-2 text-sm">
            <li v-for="link in footerEmployerLinks" :key="link.to">
              <NuxtLink :to="link.to" class="text-purple-200 hover:text-white transition">{{
                link.label
              }}</NuxtLink>
            </li>
            <li v-if="companyEmail">
              <a
                :href="`mailto:${companyEmail}`"
                class="text-purple-200 hover:text-white transition"
                >{{ companyEmail }}</a
              >
            </li>
          </ul>
        </div>
      </div>

      <div
        class="border-t border-purple-900 pt-8 flex flex-col md:flex-row justify-between items-center gap-4 text-sm text-purple-300"
      >
        <p :style="subheadingStyle">
          &copy; {{ new Date().getFullYear() }} {{ companyName }}.
          {{ copyrightText || 'All rights reserved.' }}
        </p>
        <div class="flex space-x-6">
          <NuxtLink to="/pages/privacy" class="hover:text-white transition"
            >Privacy Policy</NuxtLink
          >
          <NuxtLink to="/pages/terms" class="hover:text-white transition"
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
    subheading_text: 'Your creative talent partner for finding inspiring career opportunities.',
    copyright_text: 'All rights reserved.',
    bg_color: '#3b0764',
    heading_color: '#ffffff',
    subheading_color: '#e9d5ff',
  });

const { companyName, companyEmail, footerTagline, footerQuickLinks, footerEmployerLinks } =
  usePortalNavigation();
</script>
