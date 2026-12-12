<template>
  <footer
    v-if="isVisible"
    class="bg-white border-t border-slate-100 py-14 text-slate-600"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div
        class="bg-sky-50/50 border border-slate-100 rounded-[2rem] p-8 md:p-10 grid gap-8 mb-8"
        :class="getFooterGridClass(columnLayout)"
      >
        <div class="space-y-4" :class="columnLayout === '2_col' ? '' : 'md:col-span-2'">
          <PortalLogo
            v-if="showFooterLogo"
            :heading-text="headingText"
            :logo-size="logoSize"
            badge-class="bg-primary-50 text-primary-600 rounded-full border border-primary-100 flex items-center justify-center shrink-0"
            title-class="text-slate-800"
          />
          <p class="text-slate-500 max-w-md text-sm leading-relaxed" :style="subheadingStyle">
            {{ footerTagline || subheadingText }}
          </p>
          <PortalSocialIcons
            v-if="showSocialLinks"
            link-class="w-9 h-9 rounded-full bg-white border border-slate-200 text-slate-600 hover:bg-primary-500 hover:text-white hover:border-primary-500 flex items-center justify-center transition shadow-2xs"
          />
        </div>

        <div>
          <h4 class="text-sm font-semibold text-slate-800 mb-3" :style="headingStyle">
            Candidates
          </h4>
          <ul class="space-y-2 text-sm">
            <li v-for="link in footerQuickLinks" :key="link.to">
              <NuxtLink :to="link.to" class="hover:text-primary-600 transition" :style="linkStyle">
                {{ link.label }}
              </NuxtLink>
            </li>
          </ul>
        </div>

        <div v-if="columnLayout !== '2_col'">
          <h4 class="text-sm font-semibold text-slate-800 mb-3" :style="headingStyle">Employers</h4>
          <ul class="space-y-2 text-sm">
            <li v-for="link in footerEmployerLinks" :key="link.to">
              <NuxtLink :to="link.to" class="hover:text-primary-600 transition" :style="linkStyle">
                {{ link.label }}
              </NuxtLink>
            </li>
          </ul>
        </div>

        <div v-if="columnLayout === '4_col'">
          <h4 class="text-sm font-semibold text-slate-800 mb-3" :style="headingStyle">
            Categories
          </h4>
          <ul class="space-y-2 text-sm">
            <li v-for="link in categoryNavLinks.slice(0, 4)" :key="link.to">
              <NuxtLink :to="link.to" class="hover:text-primary-600 transition" :style="linkStyle">
                {{ link.label }}
              </NuxtLink>
            </li>
          </ul>
        </div>
      </div>

      <div
        class="flex flex-col sm:flex-row justify-between items-center gap-4 text-xs text-slate-400 px-2"
      >
        <p :style="subheadingStyle">
          &copy; {{ new Date().getFullYear() }} {{ companyName }}.
          {{ copyrightText || 'All rights reserved.' }}
        </p>
        <div class="flex items-center gap-5">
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
  heading_text: 'Company Portal',
  subheading_text: 'A calm, straightforward space for your next career step.',
  copyright_text: 'All rights reserved.',
});

const { companyName, footerTagline, footerQuickLinks, footerEmployerLinks, categoryNavLinks } =
  usePortalNavigation();
</script>
