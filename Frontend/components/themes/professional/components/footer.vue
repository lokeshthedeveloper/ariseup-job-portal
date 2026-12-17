<template>
  <footer
    v-if="isVisible"
    class="border-t"
    :class="[
      customBgIsLight
        ? 'bg-slate-100 text-slate-700 border-slate-300'
        : 'bg-slate-900 text-slate-300 border-slate-800',
      getSectionSpacingClass(spacing),
      sectionFrameClass,
    ]"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-10']">
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <!-- Left Executive Brief Card -->
        <div
          class="lg:col-span-5 rounded-lg border-l-4 border-l-primary-600 p-6 md:p-7 space-y-4"
          :class="
            customBgIsLight
              ? 'bg-white border border-slate-200'
              : 'bg-slate-800/60 border border-slate-700'
          "
        >
          <PortalLogo
            v-if="showFooterLogo"
            :heading-text="headingText"
            :logo-size="logoSize"
            badge-class="bg-primary-600 text-white flex items-center justify-center shrink-0"
            :title-class="customBgIsLight ? 'text-slate-900' : 'text-white'"
          />
          <p
            class="text-sm leading-relaxed"
            :class="customBgIsLight ? 'text-slate-600' : 'text-slate-300'"
            :style="subheadingStyle"
          >
            {{ footerTagline || subheadingText }}
          </p>
          <PortalSocialIcons
            v-if="showSocialLinks"
            :link-class="
              customBgIsLight
                ? 'w-9 h-9 rounded-lg bg-slate-100 text-slate-700 hover:bg-primary-600 hover:text-white flex items-center justify-center transition'
                : 'w-9 h-9 rounded-lg bg-slate-900 text-slate-300 hover:bg-primary-600 hover:text-white flex items-center justify-center transition'
            "
          />
        </div>

        <!-- Right Structured Columns -->
        <div
          class="lg:col-span-7 grid gap-8"
          :class="
            columnLayout === '4_col'
              ? 'grid-cols-1 sm:grid-cols-3'
              : columnLayout === '2_col'
                ? 'grid-cols-1'
                : 'grid-cols-1 sm:grid-cols-2'
          "
        >
          <div>
            <h4
              class="text-xs font-bold uppercase tracking-[0.16em] mb-4"
              :class="customBgIsLight ? 'text-slate-900' : 'text-white'"
              :style="headingStyle"
            >
              Portal Links
            </h4>
            <ul class="space-y-2.5 text-sm">
              <li v-for="link in footerQuickLinks" :key="link.to">
                <NuxtLink
                  :to="link.to"
                  class="transition"
                  :class="
                    customBgIsLight
                      ? 'text-slate-600 hover:text-primary-600'
                      : 'text-slate-400 hover:text-primary-400'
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
              class="text-xs font-bold uppercase tracking-[0.16em] mb-4"
              :class="customBgIsLight ? 'text-slate-900' : 'text-white'"
              :style="headingStyle"
            >
              Employers
            </h4>
            <ul class="space-y-2.5 text-sm">
              <li v-for="link in footerEmployerLinks" :key="link.to">
                <NuxtLink
                  :to="link.to"
                  class="transition"
                  :class="
                    customBgIsLight
                      ? 'text-slate-600 hover:text-primary-600'
                      : 'text-slate-400 hover:text-primary-400'
                  "
                  :style="linkStyle"
                >
                  {{ link.label }}
                </NuxtLink>
              </li>
            </ul>
          </div>

          <div v-if="columnLayout === '4_col'">
            <h4
              class="text-xs font-bold uppercase tracking-[0.16em] mb-4"
              :class="customBgIsLight ? 'text-slate-900' : 'text-white'"
              :style="headingStyle"
            >
              Job Channels
            </h4>
            <ul class="space-y-2.5 text-sm">
              <li v-for="link in categoryNavLinks.slice(0, 4)" :key="link.to">
                <NuxtLink
                  :to="link.to"
                  class="transition"
                  :class="
                    customBgIsLight
                      ? 'text-slate-600 hover:text-primary-600'
                      : 'text-slate-400 hover:text-primary-400'
                  "
                  :style="linkStyle"
                >
                  {{ link.label }}
                </NuxtLink>
              </li>
            </ul>
          </div>
        </div>
      </div>

      <div
        class="pt-8 border-t flex flex-col sm:flex-row justify-between items-center gap-4 text-xs"
        :class="
          customBgIsLight ? 'border-slate-300 text-slate-600' : 'border-slate-800 text-slate-400'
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
  heading_text: 'Executive Portal',
  subheading_text: 'Precision talent hiring and transparent candidate pipelines.',
  copyright_text: 'All rights reserved.',
});

const { companyName, footerTagline, footerQuickLinks, footerEmployerLinks, categoryNavLinks } =
  usePortalNavigation();
</script>
