<template>
  <footer
    v-if="isVisible"
    class="bg-gradient-to-br from-slate-900 via-primary-950 to-slate-950 text-slate-200 py-16 relative overflow-hidden"
    :style="containerStyle"
  >
    <div
      class="h-1.5 absolute top-0 inset-x-0 bg-gradient-to-r from-primary-500 via-secondary-500 to-primary-600"
    />
    <div :class="containerClass">
      <div class="grid gap-10 mb-12" :class="getFooterGridClass(columnLayout)">
        <div class="space-y-4" :class="columnLayout === '2_col' ? '' : 'md:col-span-2'">
          <PortalLogo
            v-if="showFooterLogo"
            :heading-text="headingText"
            :logo-size="logoSize"
            badge-class="bg-gradient-to-tr from-primary-500 to-secondary-500 flex items-center justify-center shadow-lg shrink-0"
            title-class="text-white"
          />
          <p class="text-slate-300 max-w-md text-sm leading-relaxed" :style="subheadingStyle">
            {{ footerTagline || subheadingText }}
          </p>
          <PortalSocialIcons
            v-if="showSocialLinks"
            link-class="w-10 h-10 rounded-2xl bg-white/10 text-white hover:bg-gradient-to-r hover:from-primary-500 hover:to-secondary-500 flex items-center justify-center transition"
          />
        </div>

        <div>
          <h4 class="text-base font-extrabold text-white mb-4" :style="headingStyle">Discover</h4>
          <ul class="space-y-2.5 text-sm">
            <li v-for="link in footerQuickLinks" :key="link.to">
              <NuxtLink
                :to="link.to"
                class="text-slate-300 hover:text-primary-300 transition"
                :style="linkStyle"
              >
                {{ link.label }}
              </NuxtLink>
            </li>
          </ul>
        </div>

        <div v-if="columnLayout !== '2_col'">
          <h4 class="text-base font-extrabold text-white mb-4" :style="headingStyle">
            Collaborate
          </h4>
          <ul class="space-y-2.5 text-sm">
            <li v-for="link in footerEmployerLinks" :key="link.to">
              <NuxtLink
                :to="link.to"
                class="text-slate-300 hover:text-secondary-300 transition"
                :style="linkStyle"
              >
                {{ link.label }}
              </NuxtLink>
            </li>
          </ul>
        </div>

        <div v-if="columnLayout === '4_col'">
          <h4 class="text-base font-extrabold text-white mb-4" :style="headingStyle">Tracks</h4>
          <ul class="space-y-2.5 text-sm">
            <li v-for="link in categoryNavLinks.slice(0, 4)" :key="link.to">
              <NuxtLink
                :to="link.to"
                class="text-slate-300 hover:text-white transition"
                :style="linkStyle"
              >
                {{ link.label }}
              </NuxtLink>
            </li>
          </ul>
        </div>
      </div>

      <div
        class="pt-8 border-t border-white/10 flex flex-col sm:flex-row justify-between items-center gap-4 text-xs text-slate-400"
      >
        <p :style="subheadingStyle">
          &copy; {{ new Date().getFullYear() }} {{ companyName }}.
          {{ copyrightText || 'All rights reserved.' }}
        </p>
        <div class="flex items-center gap-6">
          <NuxtLink to="/pages/privacy" class="hover:text-white transition" :style="linkStyle">
            Privacy Policy
          </NuxtLink>
          <NuxtLink to="/pages/terms" class="hover:text-white transition" :style="linkStyle">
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
  heading_text: 'Creative Portal',
  subheading_text: 'Where inventive talent meets visionary teams.',
  copyright_text: 'All rights reserved.',
});

const { companyName, footerTagline, footerQuickLinks, footerEmployerLinks, categoryNavLinks } =
  usePortalNavigation();
</script>
