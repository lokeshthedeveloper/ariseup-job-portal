<template>
  <footer
    v-if="isVisible"
    class="border-t"
    :class="[
      customBgIsDark
        ? 'bg-slate-950 border-slate-800 text-slate-300'
        : 'bg-white border-slate-100 text-slate-600',
      getSectionSpacingClass(spacing),
      sectionFrameClass,
    ]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <!-- Centered Pastel Floating Hub Footer -->
      <div
        class="rounded-[2.5rem] border p-8 md:p-12 text-center space-y-6 mb-8"
        :class="
          customBgIsDark
            ? 'bg-slate-900/70 border-slate-800'
            : 'bg-gradient-to-br from-sky-50/80 via-white to-rose-50/50 border-sky-100'
        "
      >
        <div class="flex flex-col items-center gap-3">
          <PortalLogo
            v-if="showFooterLogo"
            :heading-text="headingText"
            :logo-size="logoSize"
            badge-class="bg-primary-50 text-primary-600 rounded-full border border-primary-100 flex items-center justify-center shrink-0"
            :title-class="customBgIsDark ? 'text-white' : 'text-slate-800'"
          />
          <p
            class="max-w-lg text-sm leading-relaxed"
            :class="customBgIsDark ? 'text-slate-300' : 'text-slate-500'"
            :style="subheadingStyle"
          >
            {{ footerTagline || subheadingText }}
          </p>
        </div>

        <nav class="flex flex-wrap justify-center gap-2.5 pt-2">
          <NuxtLink
            v-for="link in allCompactLinks"
            :key="link.to"
            :to="link.to"
            class="px-4 py-1.5 rounded-full text-xs font-medium border transition"
            :class="
              customBgIsDark
                ? 'bg-slate-950 border-slate-700 text-slate-200 hover:border-primary-400'
                : 'bg-white border-slate-200/80 text-slate-700 hover:border-primary-400 hover:text-primary-600'
            "
            :style="linkStyle"
          >
            {{ link.label }}
          </NuxtLink>
        </nav>

        <div v-if="showSocialLinks" class="flex justify-center pt-1">
          <PortalSocialIcons
            link-class="w-9 h-9 rounded-full bg-white border border-slate-200 text-slate-600 hover:bg-primary-500 hover:text-white hover:border-primary-500 flex items-center justify-center transition shadow-2xs"
          />
        </div>
      </div>

      <div
        class="flex flex-col sm:flex-row justify-between items-center gap-4 text-xs px-2"
        :class="customBgIsDark ? 'text-slate-400' : 'text-slate-500'"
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
import { getSectionSpacingClass } from '~/utils/themeTokens';
import { computed } from 'vue';

const {
  isVisible,
  headingText,
  subheadingText,
  copyrightText,
  containerStyle,
  customBgIsDark,
  containerClass,
  subheadingStyle,
  linkStyle,
  showFooterLogo,
  showSocialLinks,
  logoSize,
  sectionFrameClass,
  spacing,
} = useComponentSettings('footer', {
  heading_text: 'Company Portal',
  subheading_text: 'A calm, straightforward space for your next career step.',
  copyright_text: 'All rights reserved.',
});

const { companyName, footerTagline, footerQuickLinks, footerEmployerLinks } = usePortalNavigation();

const allCompactLinks = computed(() => [
  ...footerQuickLinks.value,
  ...footerEmployerLinks.value.slice(0, 4),
]);
</script>
