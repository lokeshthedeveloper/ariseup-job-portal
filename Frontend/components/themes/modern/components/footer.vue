<template>
  <footer
    v-if="isVisible"
    class="border-t"
    :class="[
      customBgIsDark
        ? 'bg-zinc-950 border-zinc-800 text-zinc-300'
        : 'bg-white border-zinc-200/80 text-zinc-600',
      getSectionSpacingClass(spacing),
      sectionFrameClass,
    ]"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-6']">
      <!-- Minimalist Single-Row Top Bar -->
      <div
        class="pb-6 border-b flex flex-col lg:flex-row lg:items-center justify-between gap-6"
        :class="customBgIsDark ? 'border-zinc-800' : 'border-zinc-200/80'"
      >
        <PortalLogo
          v-if="showFooterLogo"
          :heading-text="headingText"
          :logo-size="logoSize"
          badge-class="bg-zinc-950 text-white flex items-center justify-center shrink-0"
          :title-class="
            customBgIsDark ? 'tracking-tight text-white' : 'tracking-tight text-zinc-950'
          "
        />

        <nav class="flex flex-wrap items-center gap-x-6 gap-y-2 text-xs font-bold">
          <NuxtLink
            v-for="link in footerQuickLinks"
            :key="link.to"
            :to="link.to"
            class="transition"
            :class="
              customBgIsDark
                ? 'text-zinc-300 hover:text-white'
                : 'text-zinc-600 hover:text-zinc-950'
            "
            :style="linkStyle"
          >
            {{ link.label }}
          </NuxtLink>
          <NuxtLink
            v-for="link in footerEmployerLinks.slice(0, 3)"
            :key="link.to"
            :to="link.to"
            class="transition"
            :class="
              customBgIsDark
                ? 'text-zinc-400 hover:text-white'
                : 'text-zinc-500 hover:text-primary-600'
            "
            :style="linkStyle"
          >
            {{ link.label }}
          </NuxtLink>
        </nav>

        <PortalSocialIcons
          v-if="showSocialLinks"
          link-class="w-8 h-8 rounded-full bg-zinc-100 text-zinc-600 hover:bg-zinc-900 hover:text-white flex items-center justify-center transition"
        />
      </div>

      <!-- Compact Legal & Tagline Strip -->
      <div
        class="flex flex-col sm:flex-row justify-between items-center gap-4 text-xs"
        :class="customBgIsDark ? 'text-zinc-400' : 'text-zinc-500'"
      >
        <p :style="subheadingStyle">
          &copy; {{ new Date().getFullYear() }} {{ companyName }} &mdash;
          {{ footerTagline || subheadingText }}
        </p>
        <div class="flex items-center gap-6 shrink-0">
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
import { getSectionSpacingClass } from '~/utils/themeTokens';
const {
  isVisible,
  headingText,
  subheadingText,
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
  heading_text: 'Modern Talent',
  subheading_text: 'Streamlined hiring workflows for modern companies and candidates.',
  copyright_text: 'All rights reserved.',
});

const { companyName, footerTagline, footerQuickLinks, footerEmployerLinks } = usePortalNavigation();
</script>
