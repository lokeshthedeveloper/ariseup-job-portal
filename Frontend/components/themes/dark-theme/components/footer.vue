<template>
  <footer
    v-if="isVisible"
    class="border-t relative overflow-hidden"
    :class="[
      customBgIsLight
        ? 'bg-slate-50 text-slate-700 border-slate-200'
        : 'bg-slate-950 text-slate-300 border-slate-800',
      getSectionSpacingClass(spacing),
      sectionFrameClass,
    ]"
    :style="containerStyle"
  >
    <div
      class="absolute top-0 inset-x-0 h-px bg-gradient-to-r from-transparent via-primary-500/60 to-transparent"
    />
    <div :class="[containerClass, 'space-y-10']">
      <!-- Top Telemetry Header Dock -->
      <div
        class="rounded-2xl p-6 md:p-8 flex flex-col lg:flex-row lg:items-center justify-between gap-6 border"
        :class="customBgIsLight ? 'bg-white border-slate-200' : 'bg-slate-900/70 border-slate-800'"
      >
        <div class="space-y-2 max-w-xl">
          <PortalLogo
            v-if="showFooterLogo"
            :heading-text="headingText"
            :logo-size="logoSize"
            badge-class="bg-gradient-to-br from-primary-500 to-secondary-600 flex items-center justify-center shadow-lg shrink-0"
            :title-class="customBgIsLight ? 'text-slate-900' : 'text-white'"
          />
          <p
            class="text-sm leading-relaxed"
            :class="customBgIsLight ? 'text-slate-600' : 'text-slate-400'"
            :style="subheadingStyle"
          >
            {{ footerTagline || subheadingText }}
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-3 shrink-0">
          <PortalSocialIcons
            v-if="showSocialLinks"
            :link-class="
              customBgIsLight
                ? 'w-9 h-9 rounded-xl bg-slate-100 border border-slate-200 text-slate-700 hover:border-primary-500 hover:text-primary-600 flex items-center justify-center transition'
                : 'w-9 h-9 rounded-xl bg-slate-950 border border-slate-700 text-slate-300 hover:border-primary-400 hover:text-primary-300 flex items-center justify-center transition'
            "
          />
          <NuxtLink
            to="/jobs"
            class="px-5 py-2.5 rounded-xl bg-primary-600 hover:bg-primary-500 text-white text-xs font-bold transition"
          >
            Explore Jobs &rarr;
          </NuxtLink>
        </div>
      </div>

      <!-- Structured Directory Links -->
      <div
        class="grid gap-8"
        :class="
          columnLayout === '2_col' ? 'grid-cols-1 sm:grid-cols-2' : 'grid-cols-1 sm:grid-cols-3'
        "
      >
        <div>
          <h4
            class="text-xs font-mono uppercase tracking-widest text-primary-400 mb-4"
            :style="headingStyle"
          >
            01 // Explore
          </h4>
          <ul class="space-y-2.5 text-sm">
            <li v-for="link in footerQuickLinks" :key="link.to">
              <NuxtLink
                :to="link.to"
                class="transition"
                :class="
                  customBgIsLight
                    ? 'text-slate-600 hover:text-slate-950'
                    : 'text-slate-400 hover:text-white'
                "
                :style="linkStyle"
              >
                {{ link.label }}
              </NuxtLink>
            </li>
          </ul>
        </div>

        <div v-if="columnLayout !== '2_col'">
          <h4
            class="text-xs font-mono uppercase tracking-widest text-primary-400 mb-4"
            :style="headingStyle"
          >
            02 // Talent & Partners
          </h4>
          <ul class="space-y-2.5 text-sm">
            <li v-for="link in footerEmployerLinks" :key="link.to">
              <NuxtLink
                :to="link.to"
                class="transition"
                :class="
                  customBgIsLight
                    ? 'text-slate-600 hover:text-slate-950'
                    : 'text-slate-400 hover:text-white'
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
            class="text-xs font-mono uppercase tracking-widest text-primary-400 mb-4"
            :style="headingStyle"
          >
            03 // Active Tracks
          </h4>
          <ul class="space-y-2.5 text-sm">
            <li v-for="link in categoryNavLinks.slice(0, 4)" :key="link.to">
              <NuxtLink
                :to="link.to"
                class="transition"
                :class="
                  customBgIsLight
                    ? 'text-slate-600 hover:text-slate-950'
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
        class="pt-8 border-t flex flex-col sm:flex-row justify-between items-center gap-4 text-xs"
        :class="
          customBgIsLight ? 'border-slate-200 text-slate-500' : 'border-slate-800/80 text-slate-400'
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
  columnLayout,
  showFooterLogo,
  showSocialLinks,
  logoSize,
  sectionFrameClass,
  spacing,
} = useComponentSettings('footer', {
  heading_text: 'Company Portal',
  subheading_text: 'Connecting verified employers with active talent across departments.',
  copyright_text: 'All rights reserved.',
});

const { companyName, footerTagline, footerQuickLinks, footerEmployerLinks, categoryNavLinks } =
  usePortalNavigation();
</script>
