<template>
  <footer
    v-if="isVisible"
    class="bg-slate-950 text-slate-300 border-t border-slate-800 relative overflow-hidden py-14"
    :style="containerStyle"
  >
    <div
      class="absolute top-0 inset-x-0 h-px bg-gradient-to-r from-transparent via-primary-500/60 to-transparent"
    />
    <div :class="containerClass">
      <div class="grid gap-10 mb-12" :class="getFooterGridClass(columnLayout)">
        <div class="space-y-4" :class="columnLayout === '2_col' ? '' : 'md:col-span-2'">
          <PortalLogo
            v-if="showFooterLogo"
            :heading-text="headingText"
            :logo-size="logoSize"
            badge-class="bg-gradient-to-br from-primary-500 to-secondary-600 flex items-center justify-center shadow-lg shrink-0"
            title-class="text-white"
          />
          <p class="text-slate-400 max-w-md text-sm leading-relaxed" :style="subheadingStyle">
            {{ footerTagline || subheadingText }}
          </p>
          <PortalSocialIcons
            v-if="showSocialLinks"
            link-class="w-9 h-9 rounded-xl bg-slate-900 border border-slate-800 text-slate-300 hover:border-primary-500 hover:text-primary-400 flex items-center justify-center transition"
          />
        </div>

        <div>
          <h4
            class="text-xs font-bold uppercase tracking-widest text-primary-400 mb-4"
            :style="headingStyle"
          >
            Explore
          </h4>
          <ul class="space-y-2.5 text-sm">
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
            class="text-xs font-bold uppercase tracking-widest text-primary-400 mb-4"
            :style="headingStyle"
          >
            Talent & Partners
          </h4>
          <ul class="space-y-2.5 text-sm">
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
            class="text-xs font-bold uppercase tracking-widest text-primary-400 mb-4"
            :style="headingStyle"
          >
            Open Roles
          </h4>
          <ul class="space-y-2.5 text-sm">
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
        class="pt-8 border-t border-slate-800/80 flex flex-col sm:flex-row justify-between items-center gap-4 text-xs text-slate-500"
      >
        <p :style="subheadingStyle">
          &copy; {{ new Date().getFullYear() }} {{ companyName }}.
          {{ copyrightText || 'All rights reserved.' }}
        </p>
        <div class="flex items-center gap-6">
          <NuxtLink
            to="/pages/privacy"
            class="hover:text-primary-400 transition"
            :style="linkStyle"
          >
            Privacy Policy
          </NuxtLink>
          <NuxtLink to="/pages/terms" class="hover:text-primary-400 transition" :style="linkStyle">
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
  subheading_text: 'Connecting ambitious talent with forward-thinking companies.',
  copyright_text: 'All rights reserved.',
});

const { companyName, footerTagline, footerQuickLinks, footerEmployerLinks, categoryNavLinks } =
  usePortalNavigation();
</script>
