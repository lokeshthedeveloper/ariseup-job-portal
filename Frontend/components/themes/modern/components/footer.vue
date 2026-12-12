<template>
  <footer
    v-if="isVisible"
    class="bg-white border-t border-zinc-200/80 py-14 text-zinc-600"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div class="grid gap-10 mb-12" :class="getFooterGridClass(columnLayout)">
        <div class="space-y-4" :class="columnLayout === '2_col' ? '' : 'md:col-span-2'">
          <PortalLogo
            v-if="showFooterLogo"
            :heading-text="headingText"
            :logo-size="logoSize"
            badge-class="bg-zinc-950 text-white flex items-center justify-center shrink-0"
            title-class="tracking-tight text-zinc-950"
          />
          <p class="text-zinc-500 max-w-sm text-sm leading-relaxed" :style="subheadingStyle">
            {{ footerTagline || subheadingText }}
          </p>
          <PortalSocialIcons
            v-if="showSocialLinks"
            link-class="w-9 h-9 rounded-xl bg-zinc-100 text-zinc-600 hover:bg-zinc-900 hover:text-white flex items-center justify-center transition"
          />
        </div>

        <div>
          <h4
            class="text-xs font-bold uppercase tracking-wider text-zinc-950 mb-4"
            :style="headingStyle"
          >
            Product & Portal
          </h4>
          <ul class="space-y-2.5 text-sm">
            <li v-for="link in footerQuickLinks" :key="link.to">
              <NuxtLink :to="link.to" class="hover:text-zinc-950 transition" :style="linkStyle">
                {{ link.label }}
              </NuxtLink>
            </li>
          </ul>
        </div>

        <div v-if="columnLayout !== '2_col'">
          <h4
            class="text-xs font-bold uppercase tracking-wider text-zinc-950 mb-4"
            :style="headingStyle"
          >
            Recruiting
          </h4>
          <ul class="space-y-2.5 text-sm">
            <li v-for="link in footerEmployerLinks" :key="link.to">
              <NuxtLink :to="link.to" class="hover:text-zinc-950 transition" :style="linkStyle">
                {{ link.label }}
              </NuxtLink>
            </li>
          </ul>
        </div>

        <div v-if="columnLayout === '4_col'">
          <h4
            class="text-xs font-bold uppercase tracking-wider text-zinc-950 mb-4"
            :style="headingStyle"
          >
            Filters
          </h4>
          <ul class="space-y-2.5 text-sm">
            <li v-for="link in categoryNavLinks.slice(0, 4)" :key="link.to">
              <NuxtLink :to="link.to" class="hover:text-zinc-950 transition" :style="linkStyle">
                {{ link.label }}
              </NuxtLink>
            </li>
          </ul>
        </div>
      </div>

      <div
        class="pt-6 border-t border-zinc-200/80 flex flex-col sm:flex-row justify-between items-center gap-4 text-xs text-zinc-500"
      >
        <p :style="subheadingStyle">
          &copy; {{ new Date().getFullYear() }} {{ companyName }}.
          {{ copyrightText || 'All rights reserved.' }}
        </p>
        <div class="flex items-center gap-6">
          <NuxtLink to="/pages/privacy" class="hover:text-zinc-900 transition" :style="linkStyle">
            Privacy Policy
          </NuxtLink>
          <NuxtLink to="/pages/terms" class="hover:text-zinc-900 transition" :style="linkStyle">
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
  heading_text: 'Modern Talent',
  subheading_text: 'Streamlined hiring workflows for modern companies and candidates.',
  copyright_text: 'All rights reserved.',
});

const { companyName, footerTagline, footerQuickLinks, footerEmployerLinks, categoryNavLinks } =
  usePortalNavigation();
</script>
