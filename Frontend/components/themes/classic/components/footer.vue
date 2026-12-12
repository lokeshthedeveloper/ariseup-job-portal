<template>
  <footer
    v-if="isVisible"
    class="bg-stone-900 text-stone-300 border-t-4 border-double border-stone-700 py-14"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div
        class="grid gap-10 pb-10 border-b border-stone-800"
        :class="getFooterGridClass(columnLayout)"
      >
        <div class="space-y-4" :class="columnLayout === '2_col' ? '' : 'md:col-span-2'">
          <PortalLogo
            v-if="showFooterLogo"
            :heading-text="headingText"
            :logo-size="logoSize"
            badge-class="bg-stone-800 border-2 border-primary-600 rounded-full flex items-center justify-center shrink-0"
            title-class="font-serif text-stone-50"
          />
          <p
            class="text-stone-400 max-w-md text-sm italic leading-relaxed"
            :style="subheadingStyle"
          >
            {{ footerTagline || subheadingText }}
          </p>
          <PortalSocialIcons
            v-if="showSocialLinks"
            link-class="w-9 h-9 rounded-full bg-stone-800 border border-stone-700 text-stone-300 hover:bg-primary-700 hover:text-white flex items-center justify-center transition"
          />
        </div>

        <div>
          <h4 class="text-base font-serif font-bold text-stone-100 mb-4" :style="headingStyle">
            Directory
          </h4>
          <ul class="space-y-2.5 text-sm">
            <li v-for="link in footerQuickLinks" :key="link.to">
              <NuxtLink
                :to="link.to"
                class="text-stone-400 hover:text-stone-100 hover:underline transition"
                :style="linkStyle"
              >
                {{ link.label }}
              </NuxtLink>
            </li>
          </ul>
        </div>

        <div v-if="columnLayout !== '2_col'">
          <h4 class="text-base font-serif font-bold text-stone-100 mb-4" :style="headingStyle">
            For Organizations
          </h4>
          <ul class="space-y-2.5 text-sm">
            <li v-for="link in footerEmployerLinks" :key="link.to">
              <NuxtLink
                :to="link.to"
                class="text-stone-400 hover:text-stone-100 hover:underline transition"
                :style="linkStyle"
              >
                {{ link.label }}
              </NuxtLink>
            </li>
          </ul>
        </div>

        <div v-if="columnLayout === '4_col'">
          <h4 class="text-base font-serif font-bold text-stone-100 mb-4" :style="headingStyle">
            Specialties
          </h4>
          <ul class="space-y-2.5 text-sm">
            <li v-for="link in categoryNavLinks.slice(0, 4)" :key="link.to">
              <NuxtLink
                :to="link.to"
                class="text-stone-400 hover:text-stone-100 hover:underline transition"
                :style="linkStyle"
              >
                {{ link.label }}
              </NuxtLink>
            </li>
          </ul>
        </div>
      </div>

      <div
        class="pt-8 flex flex-col sm:flex-row justify-between items-center gap-4 text-xs text-stone-400"
      >
        <p :style="subheadingStyle">
          &copy; {{ new Date().getFullYear() }} {{ companyName }}.
          {{ copyrightText || 'All rights reserved.' }}
        </p>
        <div class="flex items-center gap-6">
          <NuxtLink
            to="/pages/privacy"
            class="hover:text-stone-100 underline-offset-4 hover:underline"
            :style="linkStyle"
          >
            Privacy Policy
          </NuxtLink>
          <NuxtLink
            to="/pages/terms"
            class="hover:text-stone-100 underline-offset-4 hover:underline"
            :style="linkStyle"
          >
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
  heading_text: 'Heritage Portal',
  subheading_text: 'Connecting distinguished professionals with enduring organizations.',
  copyright_text: 'All rights reserved.',
});

const { companyName, footerTagline, footerQuickLinks, footerEmployerLinks, categoryNavLinks } =
  usePortalNavigation();
</script>
