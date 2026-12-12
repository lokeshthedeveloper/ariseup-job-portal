<template>
  <footer
    v-if="isVisible"
    class="bg-slate-950 text-white border-t-8 border-primary-600 py-14"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div class="grid gap-10 mb-12" :class="getFooterGridClass(columnLayout)">
        <div class="space-y-5" :class="columnLayout === '2_col' ? '' : 'md:col-span-2'">
          <PortalLogo
            v-if="showFooterLogo"
            :heading-text="headingText"
            :logo-size="logoSize"
            badge-class="bg-primary-600 border-4 border-white rounded-none flex items-center justify-center shadow-[4px_4px_0px_0px_rgb(var(--color-secondary-500))] shrink-0"
            title-class="uppercase tracking-wider text-white"
          />
          <p class="text-slate-300 max-w-md text-sm font-medium" :style="subheadingStyle">
            {{ footerTagline || subheadingText }}
          </p>
          <PortalSocialIcons
            v-if="showSocialLinks"
            link-class="w-10 h-10 rounded-none bg-slate-900 border-2 border-white text-white hover:bg-primary-600 hover:border-primary-600 flex items-center justify-center transition"
          />
        </div>

        <div>
          <h4
            class="text-sm font-black uppercase tracking-widest text-primary-400 mb-4"
            :style="headingStyle"
          >
            Quick Links
          </h4>
          <ul class="space-y-2.5 text-xs font-bold uppercase tracking-wider">
            <li v-for="link in footerQuickLinks" :key="link.to">
              <NuxtLink
                :to="link.to"
                class="text-slate-300 hover:text-primary-400 transition"
                :style="linkStyle"
              >
                {{ link.label }}
              </NuxtLink>
            </li>
          </ul>
        </div>

        <div v-if="columnLayout !== '2_col'">
          <h4
            class="text-sm font-black uppercase tracking-widest text-secondary-400 mb-4"
            :style="headingStyle"
          >
            Employers
          </h4>
          <ul class="space-y-2.5 text-xs font-bold uppercase tracking-wider">
            <li v-for="link in footerEmployerLinks" :key="link.to">
              <NuxtLink
                :to="link.to"
                class="text-slate-300 hover:text-secondary-400 transition"
                :style="linkStyle"
              >
                {{ link.label }}
              </NuxtLink>
            </li>
          </ul>
        </div>

        <div v-if="columnLayout === '4_col'">
          <h4
            class="text-sm font-black uppercase tracking-widest text-amber-400 mb-4"
            :style="headingStyle"
          >
            Job Tracks
          </h4>
          <ul class="space-y-2.5 text-xs font-bold uppercase tracking-wider">
            <li v-for="link in categoryNavLinks.slice(0, 4)" :key="link.to">
              <NuxtLink
                :to="link.to"
                class="text-slate-300 hover:text-amber-300 transition"
                :style="linkStyle"
              >
                {{ link.label }}
              </NuxtLink>
            </li>
          </ul>
        </div>
      </div>

      <div
        class="pt-8 border-t-4 border-slate-800 flex flex-col sm:flex-row justify-between items-center gap-4 text-xs font-black uppercase tracking-widest text-slate-400"
      >
        <p :style="subheadingStyle">
          &copy; {{ new Date().getFullYear() }} {{ companyName }}.
          {{ copyrightText || 'All rights reserved.' }}
        </p>
        <div class="flex items-center gap-6">
          <NuxtLink to="/pages/privacy" class="hover:text-white transition" :style="linkStyle">
            Privacy
          </NuxtLink>
          <NuxtLink to="/pages/terms" class="hover:text-white transition" :style="linkStyle">
            Terms
          </NuxtLink>
        </div>
      </div>
    </div>
  </footer>
</template>

<script setup lang="ts">
import { getFooterGridClass } from '~/utils/themeTokens';

const {
  isVisible,
  headingText,
  subheadingText,
  copyrightText,
  containerStyle,
  containerClass,
  headingStyle,
  subheadingStyle,
  linkStyle,
  columnLayout,
  showFooterLogo,
  showSocialLinks,
  logoSize,
} = useComponentSettings('footer', {
  heading_text: 'Bold Careers',
  subheading_text: 'High-impact opportunities without noise.',
  copyright_text: 'All rights reserved.',
});

const { companyName, footerTagline, footerQuickLinks, footerEmployerLinks, categoryNavLinks } =
  usePortalNavigation();
</script>
