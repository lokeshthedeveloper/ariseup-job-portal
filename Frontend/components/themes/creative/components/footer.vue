<template>
  <footer
    v-if="isVisible"
    class="relative overflow-hidden"
    :class="[
      customBgIsLight
        ? 'bg-gradient-to-br from-primary-50 via-white to-secondary-50 text-slate-800'
        : 'bg-gradient-to-br from-slate-900 via-primary-950 to-slate-950 text-slate-200',
      getSectionSpacingClass(spacing),
      sectionFrameClass,
    ]"
    :style="containerStyle"
  >
    <div
      class="h-2 absolute top-0 inset-x-0 bg-gradient-to-r from-primary-500 via-secondary-500 to-primary-600"
    />
    <div :class="[containerClass, 'space-y-10']">
      <!-- Top Studio Header + Pill Chips -->
      <div
        class="rounded-3xl p-7 md:p-9 border flex flex-col lg:flex-row lg:items-center justify-between gap-6"
        :class="
          customBgIsLight ? 'bg-white border-primary-100 shadow-sm' : 'bg-white/5 border-white/10'
        "
      >
        <div class="space-y-3 max-w-lg">
          <PortalLogo
            v-if="showFooterLogo"
            :heading-text="headingText"
            :logo-size="logoSize"
            badge-class="bg-gradient-to-tr from-primary-500 to-secondary-500 flex items-center justify-center shadow-lg shrink-0"
            :title-class="customBgIsLight ? 'text-slate-950' : 'text-white'"
          />
          <p
            class="text-sm leading-relaxed"
            :class="customBgIsLight ? 'text-slate-600' : 'text-slate-300'"
            :style="subheadingStyle"
          >
            {{ footerTagline || subheadingText }}
          </p>
        </div>

        <div class="flex flex-wrap gap-2">
          <NuxtLink
            v-for="link in categoryNavLinks.slice(0, 5)"
            :key="link.to"
            :to="link.to"
            class="px-3.5 py-1.5 rounded-full text-xs font-bold transition"
            :class="
              customBgIsLight
                ? 'bg-primary-50 text-primary-800 hover:bg-primary-600 hover:text-white'
                : 'bg-white/10 text-white hover:bg-primary-500'
            "
          >
            {{ link.label }}
          </NuxtLink>
        </div>
      </div>

      <!-- Bottom Columns & Socials -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-8">
        <div>
          <h4
            class="text-base font-extrabold mb-4"
            :class="customBgIsLight ? 'text-slate-950' : 'text-white'"
            :style="headingStyle"
          >
            Discover
          </h4>
          <ul class="space-y-2.5 text-sm">
            <li v-for="link in footerQuickLinks" :key="link.to">
              <NuxtLink
                :to="link.to"
                class="transition"
                :class="
                  customBgIsLight
                    ? 'text-slate-600 hover:text-primary-700'
                    : 'text-slate-300 hover:text-primary-300'
                "
                :style="linkStyle"
              >
                {{ link.label }}
              </NuxtLink>
            </li>
          </ul>
        </div>

        <div>
          <h4
            class="text-base font-extrabold mb-4"
            :class="customBgIsLight ? 'text-slate-950' : 'text-white'"
            :style="headingStyle"
          >
            Collaborate
          </h4>
          <ul class="space-y-2.5 text-sm">
            <li v-for="link in footerEmployerLinks" :key="link.to">
              <NuxtLink
                :to="link.to"
                class="transition"
                :class="
                  customBgIsLight
                    ? 'text-slate-600 hover:text-primary-700'
                    : 'text-slate-300 hover:text-secondary-300'
                "
                :style="linkStyle"
              >
                {{ link.label }}
              </NuxtLink>
            </li>
          </ul>
        </div>

        <div class="space-y-4">
          <h4
            class="text-base font-extrabold"
            :class="customBgIsLight ? 'text-slate-950' : 'text-white'"
          >
            Connect
          </h4>
          <PortalSocialIcons
            v-if="showSocialLinks"
            :link-class="
              customBgIsLight
                ? 'w-10 h-10 rounded-2xl bg-primary-100 text-primary-800 hover:bg-primary-600 hover:text-white flex items-center justify-center transition'
                : 'w-10 h-10 rounded-2xl bg-white/10 text-white hover:bg-gradient-to-r hover:from-primary-500 hover:to-secondary-500 flex items-center justify-center transition'
            "
          />
        </div>
      </div>

      <div
        class="pt-8 border-t flex flex-col sm:flex-row justify-between items-center gap-4 text-xs"
        :class="
          customBgIsLight ? 'border-primary-100 text-slate-600' : 'border-white/10 text-slate-400'
        "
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
import { getSectionSpacingClass } from '~/utils/themeTokens';
const {
  isVisible,
  headingText,
  subheadingText,
  copyrightText,
  containerStyle,
  customBgIsLight,
  containerClass,
  headingStyle,
  subheadingStyle,
  linkStyle,
  showFooterLogo,
  showSocialLinks,
  logoSize,
  sectionFrameClass,
  spacing,
} = useComponentSettings('footer', {
  heading_text: 'Creative Portal',
  subheading_text: 'Where inventive talent meets visionary teams.',
  copyright_text: 'All rights reserved.',
});

const { companyName, footerTagline, footerQuickLinks, footerEmployerLinks, categoryNavLinks } =
  usePortalNavigation();
</script>
