<template>
  <footer
    v-if="isVisible"
    class="border-t-4 border-t-primary-700"
    :class="[
      customBgIsLight ? 'bg-slate-100 text-slate-700' : 'bg-slate-900 text-slate-300',
      getSectionSpacingClass(spacing),
      sectionFrameClass,
    ]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <!-- Architectural Hairline Divided Grid -->
      <div
        class="grid grid-cols-1 border divide-y md:divide-y-0 md:divide-x"
        :class="[
          columnLayout === '4_col'
            ? 'md:grid-cols-4'
            : columnLayout === '2_col'
              ? 'md:grid-cols-2'
              : 'md:grid-cols-3',
          customBgIsLight
            ? 'border-slate-300 divide-slate-300 bg-white'
            : 'border-slate-800 divide-slate-800 bg-slate-950/30',
        ]"
      >
        <div class="p-7 space-y-4">
          <PortalLogo
            v-if="showFooterLogo"
            :heading-text="headingText"
            :logo-size="logoSize"
            badge-class="bg-primary-700 rounded-xs flex items-center justify-center shrink-0"
            :title-class="
              customBgIsLight
                ? 'uppercase tracking-wider text-slate-950'
                : 'uppercase tracking-wider text-white'
            "
          />
          <p
            class="text-xs leading-6"
            :class="customBgIsLight ? 'text-slate-600' : 'text-slate-400'"
            :style="subheadingStyle"
          >
            {{ footerTagline || subheadingText }}
          </p>
          <PortalSocialIcons
            v-if="showSocialLinks"
            :link-class="
              customBgIsLight
                ? 'w-8 h-8 rounded-xs bg-slate-200 text-slate-700 hover:bg-primary-700 hover:text-white flex items-center justify-center transition'
                : 'w-8 h-8 rounded-xs bg-slate-800 text-slate-300 hover:bg-primary-700 hover:text-white flex items-center justify-center transition'
            "
          />
        </div>

        <div class="p-7">
          <h4
            class="text-xs font-bold uppercase tracking-[0.2em] mb-4"
            :class="customBgIsLight ? 'text-slate-950' : 'text-white'"
            :style="headingStyle"
          >
            Navigation
          </h4>
          <ul class="space-y-2 text-xs">
            <li v-for="link in footerQuickLinks" :key="link.to">
              <NuxtLink
                :to="link.to"
                class="transition"
                :class="
                  customBgIsLight
                    ? 'text-slate-600 hover:text-primary-700'
                    : 'text-slate-400 hover:text-white'
                "
                :style="linkStyle"
              >
                {{ link.label }}
              </NuxtLink>
            </li>
          </ul>
        </div>

        <div v-if="columnLayout !== '2_col'" class="p-7">
          <h4
            class="text-xs font-bold uppercase tracking-[0.2em] mb-4"
            :class="customBgIsLight ? 'text-slate-950' : 'text-white'"
            :style="headingStyle"
          >
            Enterprise Desk
          </h4>
          <ul class="space-y-2 text-xs">
            <li v-for="link in footerEmployerLinks" :key="link.to">
              <NuxtLink
                :to="link.to"
                class="transition"
                :class="
                  customBgIsLight
                    ? 'text-slate-600 hover:text-primary-700'
                    : 'text-slate-400 hover:text-white'
                "
                :style="linkStyle"
              >
                {{ link.label }}
              </NuxtLink>
            </li>
          </ul>
        </div>

        <div v-if="columnLayout === '4_col'" class="p-7">
          <h4
            class="text-xs font-bold uppercase tracking-[0.2em] mb-4"
            :class="customBgIsLight ? 'text-slate-950' : 'text-white'"
            :style="headingStyle"
          >
            Opportunities
          </h4>
          <ul class="space-y-2 text-xs">
            <li v-for="link in categoryNavLinks.slice(0, 4)" :key="link.to">
              <NuxtLink
                :to="link.to"
                class="transition"
                :class="
                  customBgIsLight
                    ? 'text-slate-600 hover:text-primary-700'
                    : 'text-slate-400 hover:text-white'
                "
                :style="linkStyle"
              >
                {{ link.label }}
              </NuxtLink>
            </li>
          </ul>
        </div>
      </div>

      <div
        class="pt-6 flex flex-col sm:flex-row justify-between items-center gap-4 text-[11px] uppercase tracking-wider"
        :class="customBgIsLight ? 'text-slate-600' : 'text-slate-400'"
      >
        <p :style="subheadingStyle">
          &copy; {{ new Date().getFullYear() }} {{ companyName }}.
          {{ copyrightText || 'All rights reserved.' }}
        </p>
        <div class="flex items-center gap-6">
          <NuxtLink
            to="/pages/privacy"
            class="hover:text-primary-500 transition"
            :style="linkStyle"
          >
            Privacy Policy
          </NuxtLink>
          <NuxtLink to="/pages/terms" class="hover:text-primary-500 transition" :style="linkStyle">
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
  columnLayout,
  showFooterLogo,
  showSocialLinks,
  logoSize,
  sectionFrameClass,
  spacing,
} = useComponentSettings('footer', {
  heading_text: 'Corporate Portal',
  subheading_text: 'Structured recruitment solutions for verified organizations.',
  copyright_text: 'All rights reserved.',
});

const { companyName, footerTagline, footerQuickLinks, footerEmployerLinks, categoryNavLinks } =
  usePortalNavigation();
</script>
