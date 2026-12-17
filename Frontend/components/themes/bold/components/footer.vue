<template>
  <footer
    v-if="isVisible"
    class="border-t-8 border-primary-600"
    :class="[
      customBgIsLight ? 'bg-amber-50 text-slate-950' : 'bg-slate-950 text-white',
      getSectionSpacingClass(spacing),
      sectionFrameClass,
    ]"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-10']">
      <!-- Brutalist Full-Width Brand Nameplate Band -->
      <div
        class="pb-8 border-b-4 flex flex-col md:flex-row md:items-center justify-between gap-6"
        :class="customBgIsLight ? 'border-slate-950' : 'border-slate-800'"
      >
        <div class="space-y-3">
          <PortalLogo
            v-if="showFooterLogo"
            :heading-text="headingText"
            :logo-size="logoSize"
            badge-class="bg-primary-600 border-4 border-white rounded-none flex items-center justify-center shadow-[4px_4px_0px_0px_rgb(var(--color-secondary-500))] shrink-0"
            :title-class="
              customBgIsLight
                ? 'uppercase tracking-wider text-slate-950'
                : 'uppercase tracking-wider text-white'
            "
          />
          <p
            class="max-w-lg text-sm font-bold"
            :class="customBgIsLight ? 'text-slate-700' : 'text-slate-300'"
            :style="subheadingStyle"
          >
            {{ footerTagline || subheadingText }}
          </p>
        </div>

        <PortalSocialIcons
          v-if="showSocialLinks"
          link-class="w-10 h-10 rounded-none bg-amber-300 border-2 border-slate-950 text-slate-950 hover:bg-primary-600 hover:text-white flex items-center justify-center transition"
        />
      </div>

      <!-- Boxed Directory Track Blocks -->
      <div
        class="grid gap-6"
        :class="
          columnLayout === '4_col'
            ? 'grid-cols-1 sm:grid-cols-3'
            : columnLayout === '2_col'
              ? 'grid-cols-1'
              : 'grid-cols-1 sm:grid-cols-2'
        "
      >
        <div
          class="p-6 border-4"
          :class="
            customBgIsLight
              ? 'bg-white border-slate-950 shadow-[6px_6px_0px_0px_rgba(15,23,42,1)]'
              : 'bg-slate-900 border-slate-700 shadow-[6px_6px_0px_0px_rgb(var(--color-primary-600))]'
          "
        >
          <h4
            class="text-sm font-black uppercase tracking-widest mb-4"
            :class="customBgIsLight ? 'text-primary-700' : 'text-amber-300'"
            :style="headingStyle"
          >
            Quick Links
          </h4>
          <ul class="grid grid-cols-2 gap-2.5 text-xs font-black uppercase tracking-wider">
            <li v-for="link in footerQuickLinks" :key="link.to">
              <NuxtLink :to="link.to" class="hover:text-primary-500 transition" :style="linkStyle">
                {{ link.label }}
              </NuxtLink>
            </li>
          </ul>
        </div>

        <div
          v-if="columnLayout !== '2_col'"
          class="p-6 border-4"
          :class="
            customBgIsLight
              ? 'bg-white border-slate-950 shadow-[6px_6px_0px_0px_rgba(15,23,42,1)]'
              : 'bg-slate-900 border-slate-700 shadow-[6px_6px_0px_0px_rgb(var(--color-secondary-500))]'
          "
        >
          <h4
            class="text-sm font-black uppercase tracking-widest mb-4"
            :class="customBgIsLight ? 'text-slate-950' : 'text-primary-400'"
            :style="headingStyle"
          >
            Employers & Partners
          </h4>
          <ul class="grid grid-cols-2 gap-2.5 text-xs font-black uppercase tracking-wider">
            <li v-for="link in footerEmployerLinks" :key="link.to">
              <NuxtLink :to="link.to" class="hover:text-primary-500 transition" :style="linkStyle">
                {{ link.label }}
              </NuxtLink>
            </li>
          </ul>
        </div>

        <div
          v-if="columnLayout === '4_col'"
          class="p-6 border-4"
          :class="customBgIsLight ? 'bg-white border-slate-950' : 'bg-slate-900 border-slate-700'"
        >
          <h4
            class="text-sm font-black uppercase tracking-widest mb-4 text-primary-400"
            :style="headingStyle"
          >
            Job Tracks
          </h4>
          <ul class="space-y-2 text-xs font-black uppercase tracking-wider">
            <li v-for="link in categoryNavLinks.slice(0, 4)" :key="link.to">
              <NuxtLink :to="link.to" class="hover:text-amber-300 transition" :style="linkStyle">
                {{ link.label }}
              </NuxtLink>
            </li>
          </ul>
        </div>
      </div>

      <div
        class="pt-8 border-t-4 flex flex-col sm:flex-row justify-between items-center gap-4 text-xs font-black uppercase tracking-widest"
        :class="
          customBgIsLight ? 'border-slate-950 text-slate-700' : 'border-slate-800 text-slate-400'
        "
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
            Privacy
          </NuxtLink>
          <NuxtLink to="/pages/terms" class="hover:text-primary-500 transition" :style="linkStyle">
            Terms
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
  heading_text: 'Bold Careers',
  subheading_text: 'Direct jobs, zero gatekeeping, and rapid feedback.',
  copyright_text: 'All rights reserved.',
});

const { companyName, footerTagline, footerQuickLinks, footerEmployerLinks, categoryNavLinks } =
  usePortalNavigation();
</script>
