<template>
  <footer
    class="bg-slate-900 text-slate-300 border-t border-slate-800"
    v-if="isVisible"
    :style="containerStyle"
  >
    <div class="container mx-auto px-4 py-12">
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
        <div class="space-y-4">
          <PortalLogo
            :heading-text="headingText"
            badge-class="w-10 h-10 bg-slate-800 rounded-md flex items-center justify-center shrink-0"
            title-class="text-xl font-bold text-white"
          />
          <p class="text-slate-400 text-sm leading-relaxed" :style="subheadingStyle">
            {{ footerTagline || subheadingText }}
          </p>
          <div v-if="companyWebsite || companyEmail" class="space-y-1.5 text-sm text-slate-400">
            <div v-if="companyWebsite">
              <a
                :href="
                  companyWebsite.startsWith('http') ? companyWebsite : `https://${companyWebsite}`
                "
                target="_blank"
                rel="noopener"
                class="hover:text-white transition"
              >
                {{ companyWebsite }}
              </a>
            </div>
            <div v-if="companyEmail">
              <a :href="`mailto:${companyEmail}`" class="hover:text-white transition">{{
                companyEmail
              }}</a>
            </div>
          </div>
          <PortalSocialIcons
            link-class="w-9 h-9 rounded bg-slate-800 text-slate-300 hover:bg-primary-600 hover:text-white flex items-center justify-center transition"
          />
        </div>

        <div>
          <h4 class="text-sm font-bold uppercase tracking-wider text-white mb-4">
            For Job Seekers
          </h4>
          <ul class="space-y-2 text-sm">
            <li>
              <NuxtLink to="/jobs" class="text-slate-400 hover:text-white transition"
                >Browse Jobs</NuxtLink
              >
            </li>
            <li>
              <NuxtLink
                to="/employee/resume-builder"
                class="text-slate-400 hover:text-white transition"
                >Resume Builder</NuxtLink
              >
            </li>
            <li>
              <NuxtLink to="/resume-services" class="text-slate-400 hover:text-white transition"
                >Resume Services</NuxtLink
              >
            </li>
          </ul>
        </div>

        <div>
          <h4 class="text-sm font-bold uppercase tracking-wider text-white mb-4">For Employers</h4>
          <ul class="space-y-2 text-sm">
            <li v-for="link in footerEmployerLinks" :key="link.to">
              <NuxtLink :to="link.to" class="text-slate-400 hover:text-white transition">{{
                link.label
              }}</NuxtLink>
            </li>
          </ul>
        </div>

        <div>
          <h4 class="text-sm font-bold uppercase tracking-wider text-white mb-4">Company</h4>
          <ul class="space-y-2 text-sm">
            <li v-for="link in footerQuickLinks" :key="link.to">
              <NuxtLink :to="link.to" class="text-slate-400 hover:text-white transition">{{
                link.label
              }}</NuxtLink>
            </li>
          </ul>
        </div>
      </div>

      <div
        class="border-t border-slate-800 mt-10 pt-6 flex flex-col md:flex-row justify-between items-center gap-4 text-sm text-slate-400"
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
    subheading_text: 'Building careers and connecting verified talent with great organizations.',
    copyright_text: 'All rights reserved.',
    bg_color: '#0f172a',
    heading_color: '#ffffff',
    subheading_color: '#94a3b8',
  });

const {
  companyName,
  companyEmail,
  companyWebsite,
  footerTagline,
  footerQuickLinks,
  footerEmployerLinks,
} = usePortalNavigation();
</script>
