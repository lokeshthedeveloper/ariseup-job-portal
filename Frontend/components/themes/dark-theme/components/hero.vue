<template>
  <section
    v-if="isVisible"
    class="relative overflow-hidden border-b border-slate-800 text-slate-100"
    :class="[getHeroPaddingClass(sectionHeight), sectionFrameClass]"
    :style="bannerAppearance.style"
  >
    <PortalHeroPatternLayer
      :pattern="bannerAppearance.resolvedPattern"
      :is-dark="bannerAppearance.isDarkSurface"
      :disabled="bannerAppearance.hasBannerImage"
    />
    <div
      v-if="isDirectHeroOverlay"
      aria-hidden="true"
      :style="{ height: 'var(--portal-hero-header-h, 0px)' }"
    />
    <div :class="['relative z-10', containerClass]">
      <div
        class="space-y-10"
        :class="getShowcaseCardClass(bannerAppearance.isDarkSurface)"
        :style="cardSurfaceStyle"
      >
        <div
          :class="
            isHeaderCentered(false)
              ? 'text-center max-w-3xl mx-auto space-y-5'
              : 'grid grid-cols-1 lg:grid-cols-12 gap-8 items-end'
          "
        >
          <div :class="isHeaderCentered(false) ? 'space-y-5' : 'lg:col-span-8 space-y-5'">
            <span
              class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full text-xs font-bold uppercase tracking-widest bg-primary-500/15 text-primary-300 border border-primary-500/30"
            >
              <span class="w-2 h-2 rounded-full bg-primary-400 animate-pulse" />
              {{ companyName }} Talent Network
            </span>
            <h1
              class="text-4xl md:text-6xl font-extrabold tracking-tight leading-[1.06]"
              :class="heroCardIsDark ? 'text-white' : 'text-slate-900'"
              :style="headingStyle"
            >
              {{ headingText }}
            </h1>
          </div>

          <div :class="isHeaderCentered(false) ? 'space-y-4' : 'lg:col-span-4 space-y-4 lg:pb-1'">
            <p
              class="text-base leading-relaxed"
              :class="heroCardIsDark ? 'text-slate-300' : 'text-slate-600'"
              :style="subheadingStyle"
            >
              {{ subheadingText }}
            </p>
            <div
              v-if="showSecondaryCta"
              class="flex flex-wrap gap-3"
              :class="isHeaderCentered(false) ? 'justify-center' : ''"
            >
              <NuxtLink
                to="/employer/register"
                class="px-5 py-2.5 text-xs bg-slate-900/90 border border-slate-700 hover:border-primary-400 text-slate-100 rounded-xl font-semibold transition"
              >
                {{ secondaryButtonText || 'Start Hiring' }} &rarr;
              </NuxtLink>
            </div>
          </div>
        </div>

        <div
          class="rounded-2xl bg-slate-900/85 border border-slate-800 p-3 md:p-4 backdrop-blur-xl shadow-2xl"
        >
          <HeroSearchForm
            theme-slug="dark-theme"
            variant="glass"
            :dark-surface="true"
            :show-trending-tags="showTrendingTags"
            :search-placeholder="searchPlaceholder"
            :location-placeholder="locationPlaceholder"
            :button-text="buttonText || 'Find Jobs'"
            :button-style-variant="buttonStyleVariant"
            :button-style="buttonStyle"
          />
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import HeroSearchForm from '~/components/website/shared/HeroSearchForm.vue';
import PortalHeroPatternLayer from '~/components/website/shared/PortalHeroPatternLayer.vue';
import { getHeroPaddingClass } from '~/utils/themeTokens';

const {
  isVisible,
  headingText,
  subheadingText,
  buttonText,
  secondaryButtonText,
  searchPlaceholder,
  locationPlaceholder,
  headingStyle,
  subheadingStyle,
  buttonStyle,
  isHeaderCentered,
  containerClass,
  sectionFrameClass,
  sectionHeight,
  buttonStyleVariant,
  bannerAppearance,
  showTrendingTags,
  showSecondaryCta,
  isDirectHeroOverlay,
  cardSurfaceStyle,
  getShowcaseCardClass,
  heroCardIsDark,
} = useComponentSettings('hero-section', {
  heading_text: 'Build What Matters Next',
  subheading_text:
    'Connect directly with high-growth hiring teams across engineering, product, and operations.',
  button_text: 'Explore Roles',
  secondary_button_text: 'For Employers',
});

const { companyName } = usePortalNavigation();
</script>
