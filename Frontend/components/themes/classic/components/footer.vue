<template>
  <footer
    v-if="isVisible"
    class="border-t-4 border-double"
    :class="[
      customBgIsLight
        ? 'bg-stone-100 text-stone-700 border-stone-300'
        : 'bg-stone-900 text-stone-300 border-stone-700',
      getSectionSpacingClass(spacing),
      sectionFrameClass,
    ]"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-8 text-center']">
      <!-- Centered Editorial Colophon Crest -->
      <div class="flex flex-col items-center gap-3 max-w-xl mx-auto">
        <PortalLogo
          v-if="showFooterLogo"
          :heading-text="headingText"
          :logo-size="logoSize"
          badge-class="bg-stone-800 border-2 border-primary-600 rounded-full flex items-center justify-center shrink-0"
          :title-class="customBgIsLight ? 'font-serif text-stone-900' : 'font-serif text-stone-50'"
        />
        <p
          class="text-sm font-serif italic leading-relaxed"
          :class="customBgIsLight ? 'text-stone-600' : 'text-stone-400'"
          :style="subheadingStyle"
        >
          {{ footerTagline || subheadingText }}
        </p>
        <div v-if="showSocialLinks" class="pt-1">
          <PortalSocialIcons
            :link-class="
              customBgIsLight
                ? 'w-9 h-9 rounded-full bg-white border border-stone-300 text-stone-700 hover:bg-primary-700 hover:text-white flex items-center justify-center transition'
                : 'w-9 h-9 rounded-full bg-stone-800 border border-stone-700 text-stone-300 hover:bg-primary-700 hover:text-white flex items-center justify-center transition'
            "
          />
        </div>
      </div>

      <!-- Horizontal Rule-Framed Directory Bar -->
      <div
        class="border-y py-5 space-y-3"
        :class="customBgIsLight ? 'border-stone-300' : 'border-stone-800'"
      >
        <div
          class="flex flex-wrap justify-center gap-x-8 gap-y-2 text-xs font-sans font-semibold uppercase tracking-widest"
        >
          <NuxtLink
            v-for="link in footerQuickLinks"
            :key="link.to"
            :to="link.to"
            class="transition hover:underline underline-offset-4"
            :class="
              customBgIsLight
                ? 'text-stone-700 hover:text-primary-700'
                : 'text-stone-300 hover:text-white'
            "
            :style="linkStyle"
          >
            {{ link.label }}
          </NuxtLink>
        </div>
        <div
          v-if="columnLayout !== '2_col'"
          class="flex flex-wrap justify-center gap-x-6 gap-y-1.5 text-xs font-serif italic"
        >
          <NuxtLink
            v-for="link in footerEmployerLinks"
            :key="link.to"
            :to="link.to"
            class="transition hover:underline"
            :class="
              customBgIsLight
                ? 'text-stone-500 hover:text-stone-900'
                : 'text-stone-400 hover:text-stone-200'
            "
            :style="linkStyle"
          >
            {{ link.label }}
          </NuxtLink>
        </div>
      </div>

      <div
        class="flex flex-col sm:flex-row justify-between items-center gap-4 text-xs"
        :class="customBgIsLight ? 'text-stone-500' : 'text-stone-400'"
      >
        <p :style="subheadingStyle">
          &copy; {{ new Date().getFullYear() }} {{ companyName }}.
          {{ copyrightText || 'All rights reserved.' }}
        </p>
        <div class="flex items-center gap-6">
          <NuxtLink to="/pages/privacy" class="hover:underline" :style="linkStyle">
            Privacy Policy
          </NuxtLink>
          <NuxtLink to="/pages/terms" class="hover:underline" :style="linkStyle">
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
  copyrightText,
  containerStyle,
  customBgIsLight,
  containerClass,
  subheadingStyle,
  linkStyle,
  columnLayout,
  showFooterLogo,
  showSocialLinks,
  logoSize,
  sectionFrameClass,
  spacing,
} = useComponentSettings('footer', {
  heading_text: 'Classic Portal',
  subheading_text: 'An established directory of verified employers and enduring careers.',
  copyright_text: 'All rights reserved.',
});

const { companyName, footerTagline, footerQuickLinks, footerEmployerLinks } = usePortalNavigation();
</script>
