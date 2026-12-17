<template>
  <section
    v-if="isVisible"
    class="border-b-4 border-slate-950 text-white relative overflow-hidden"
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
        class="space-y-8"
        :class="getShowcaseCardClass(bannerAppearance.isDarkSurface)"
        :style="cardSurfaceStyle"
      >
        <div class="space-y-4" :class="isHeaderCentered(false) ? 'text-center' : 'text-left'">
          <span
            class="inline-block bg-amber-300 text-slate-950 border-2 border-slate-950 px-3.5 py-1 text-xs font-black uppercase tracking-widest"
          >
            {{ companyName }} // CAREERS
          </span>
          <h1
            class="text-4xl md:text-6xl lg:text-7xl font-black uppercase tracking-tight leading-[0.96]"
            :class="heroCardIsDark ? 'text-white' : 'text-slate-950'"
            :style="headingStyle"
          >
            {{ headingText }}
          </h1>
          <p
            class="text-lg font-semibold max-w-3xl"
            :class="[
              heroCardIsDark ? 'text-white/90' : 'text-slate-700',
              isHeaderCentered(false) ? 'mx-auto' : '',
            ]"
            :style="subheadingStyle"
          >
            {{ subheadingText }}
          </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
          <div
            class="bg-white border-4 border-slate-950 p-3 shadow-[8px_8px_0px_0px_rgba(15,23,42,1)]"
            :class="showSecondaryCta ? 'lg:col-span-9' : 'lg:col-span-12'"
          >
            <HeroSearchForm
              theme-slug="bold"
              variant="brutalist"
              :dark-surface="false"
              :show-trending-tags="showTrendingTags"
              :search-placeholder="searchPlaceholder"
              :location-placeholder="locationPlaceholder"
              :button-text="buttonText || 'FIND JOBS'"
              :button-style-variant="buttonStyleVariant"
              :button-style="buttonStyle"
            />
          </div>

          <NuxtLink
            v-if="showSecondaryCta"
            to="/jobs"
            class="lg:col-span-3 bg-amber-300 hover:bg-white text-slate-950 border-4 border-slate-950 p-6 shadow-[8px_8px_0px_0px_rgba(15,23,42,1)] flex flex-col justify-between transition group"
          >
            <span class="text-[11px] font-black uppercase tracking-widest">Direct Access</span>
            <span class="text-lg font-black uppercase leading-tight mt-2">
              {{ secondaryButtonText || 'Browse All Jobs' }} &rarr;
            </span>
          </NuxtLink>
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
  heading_text: 'Real Roles. Zero Fluff.',
  subheading_text: 'High-impact career opportunities straight from verified hiring teams.',
  button_text: 'Find Jobs',
  secondary_button_text: 'Post Opening',
});

const { companyName } = usePortalNavigation();
</script>
