<template>
  <footer
    v-if="isVisible"
    class="bg-slate-900 text-slate-300 border-t-4 border-t-primary-700 py-12"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div
        class="grid gap-8 pb-10 border-b border-slate-800"
        :class="getFooterGridClass(columnLayout)"
      >
        <div class="space-y-4" :class="columnLayout === '2_col' ? '' : 'md:col-span-2'">
          <PortalLogo
            v-if="showFooterLogo"
            :heading-text="headingText"
            :logo-size="logoSize"
            badge-class="bg-primary-700 rounded-xs flex items-center justify-center shrink-0"
            title-class="uppercase tracking-wider text-white"
          />
          <p class="text-slate-400 max-w-md text-xs leading-6" :style="subheadingStyle">
            {{ footerTagline || subheadingText }}
          </p>
          <PortalSocialIcons
            v-if="showSocialLinks"
            link-class="w-8 h-8 rounded-xs bg-slate-800 text-slate-300 hover:bg-primary-700 hover:text-white flex items-center justify-center transition"
          />
        </div>

        <div>
          <h4
            class="text-xs font-bold uppercase tracking-[0.2em] text-white mb-4"
            :style="headingStyle"
          >
            Navigation
          </h4>
          <ul class="space-y-2 text-xs">
            <li v-for="link in footerQuickLinks" :key="link.to">
              <NuxtLink
                :to="link.to"
                class="text-slate-400 hover:text-white transition"
                :style="linkStyle"
              >
                {{ link.label }}
              </NuxtLink>
            </li>
          </ul>
        </div>

        <div v-if="columnLayout !== '2_col'">
          <h4
            class="text-xs font-bold uppercase tracking-[0.2em] text-white mb-4"
            :style="headingStyle"
          >
            Enterprise Desk
          </h4>
          <ul class="space-y-2 text-xs">
            <li v-for="link in footerEmployerLinks" :key="link.to">
              <NuxtLink
                :to="link.to"
                class="text-slate-400 hover:text-white transition"
                :style="linkStyle"
              >
                {{ link.label }}
              </NuxtLink>
            </li>
          </ul>
        </div>

        <div v-if="columnLayout === '4_col'">
          <h4
            class="text-xs font-bold uppercase tracking-[0.2em] text-white mb-4"
            :style="headingStyle"
          >
            Opportunities
          </h4>
          <ul class="space-y-2 text-xs">
            <li v-for="link in categoryNavLinks.slice(0, 4)" :key="link.to">
              <NuxtLink
                :to="link.to"
                class="text-slate-400 hover:text-white transition"
                :style="linkStyle"
              >
                {{ link.label }}
              </NuxtLink>
            </li>
          </ul>
        </div>
      </div>

      <div
        class="pt-6 flex flex-col sm:flex-row justify-between items-center gap-4 text-[11px] uppercase tracking-wider text-slate-400"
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
  heading_text: 'Corporate Portal',
  subheading_text: 'Enterprise-grade recruitment portal built for verified hiring.',
  copyright_text: 'All rights reserved.',
});

const { companyName, footerTagline, footerQuickLinks, footerEmployerLinks, categoryNavLinks } =
  usePortalNavigation();
</script>
