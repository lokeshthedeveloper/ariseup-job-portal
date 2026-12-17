<template>
  <footer
    v-if="isVisible"
    class="border-t transition-colors"
    :class="[
      customBgIsDark
        ? 'bg-slate-950 border-slate-800 text-slate-300'
        : 'bg-slate-50 border-slate-200 text-slate-700',
      getSectionSpacingClass(spacing),
      sectionFrameClass,
    ]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div class="grid gap-8 mb-10" :class="getFooterGridClass(columnLayout)">
        <div class="space-y-4" :class="columnLayout === '2_col' ? '' : 'md:col-span-2'">
          <PortalLogo
            v-if="showFooterLogo"
            :heading-text="headingText"
            :logo-size="logoSize"
            :title-class="customBgIsDark ? 'text-white' : 'text-slate-900'"
          />
          <p
            class="max-w-md text-sm leading-relaxed"
            :class="customBgIsDark ? 'text-slate-400' : 'text-slate-600'"
            :style="subheadingStyle"
          >
            {{ footerTagline || subheadingText }}
          </p>
          <PortalSocialIcons v-if="showSocialLinks" />
        </div>

        <div>
          <h4
            class="text-sm font-bold uppercase tracking-wider mb-4"
            :class="customBgIsDark ? 'text-white' : 'text-slate-900'"
            :style="headingStyle"
          >
            Quick Links
          </h4>
          <ul class="space-y-2.5 text-sm">
            <li v-for="link in footerQuickLinks" :key="link.to">
              <NuxtLink :to="link.to" class="hover:text-primary-600 transition" :style="linkStyle">
                {{ link.label }}
              </NuxtLink>
            </li>
          </ul>
        </div>

        <div v-if="columnLayout !== '2_col'">
          <h4
            class="text-sm font-bold uppercase tracking-wider mb-4"
            :class="customBgIsDark ? 'text-white' : 'text-slate-900'"
            :style="headingStyle"
          >
            Employers & Partners
          </h4>
          <ul class="space-y-2.5 text-sm">
            <li v-for="link in footerEmployerLinks" :key="link.to">
              <NuxtLink :to="link.to" class="hover:text-primary-600 transition" :style="linkStyle">
                {{ link.label }}
              </NuxtLink>
            </li>
          </ul>
        </div>

        <div v-if="columnLayout === '4_col'">
          <h4
            class="text-sm font-bold uppercase tracking-wider mb-4"
            :class="customBgIsDark ? 'text-white' : 'text-slate-900'"
            :style="headingStyle"
          >
            Job Categories
          </h4>
          <ul class="space-y-2.5 text-sm">
            <li v-for="link in categoryNavLinks.slice(0, 4)" :key="link.to">
              <NuxtLink :to="link.to" class="hover:text-primary-600 transition" :style="linkStyle">
                {{ link.label }}
              </NuxtLink>
            </li>
          </ul>
        </div>
      </div>

      <div
        class="pt-8 border-t flex flex-col sm:flex-row justify-between items-center gap-4 text-sm"
        :class="
          customBgIsDark ? 'border-slate-800 text-slate-400' : 'border-slate-200 text-slate-500'
        "
      >
        <p :style="subheadingStyle">
          &copy; {{ new Date().getFullYear() }} {{ companyName }}.
          {{ copyrightText || 'All rights reserved.' }}
        </p>
        <div class="flex items-center gap-6">
          <NuxtLink
            to="/pages/privacy"
            class="hover:text-primary-600 transition"
            :style="linkStyle"
          >
            Privacy Policy
          </NuxtLink>
          <NuxtLink to="/pages/terms" class="hover:text-primary-600 transition" :style="linkStyle">
            Terms of Service
          </NuxtLink>
        </div>
      </div>
    </div>
  </footer>
</template>

<script setup lang="ts">
import { getFooterGridClass, getSectionSpacingClass } from '~/utils/themeTokens';

const {
  isVisible,
  headingText,
  subheadingText,
  copyrightText,
  containerStyle,
  customBgIsDark,
  containerClass,
  headingStyle,
  subheadingStyle,
  linkStyle,
  columnLayout,
  showFooterLogo,
  showSocialLinks,
  logoSize,
  sectionFrameClass,
  spacing,
} = useComponentSettings('footer', {
  heading_text: 'Company Portal',
  subheading_text: 'Your trusted partner in finding the perfect career opportunity.',
  copyright_text: 'All rights reserved.',
});

const { companyName, footerTagline, footerQuickLinks, footerEmployerLinks, categoryNavLinks } =
  usePortalNavigation();
</script>
