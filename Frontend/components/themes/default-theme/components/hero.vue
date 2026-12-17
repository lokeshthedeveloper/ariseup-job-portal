<template>
  <section
    v-if="isVisible"
    class="relative overflow-hidden border-b border-slate-200 transition-all"
    :class="[
      getHeroPaddingClass(sectionHeight),
      sectionFrameClass,
      bannerAppearance.isDarkSurface ? 'text-white' : 'text-slate-900',
    ]"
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
      <div :class="getShowcaseCardClass(bannerAppearance.isDarkSurface)" :style="cardSurfaceStyle">
        <div
          class="space-y-6"
          :class="textAlignment === 'center' ? 'text-center max-w-3xl mx-auto' : ''"
        >
          <span
            class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full text-xs font-semibold uppercase tracking-wider border"
            :class="
              heroCardIsDark
                ? 'bg-white/15 text-white border-white/25 backdrop-blur-xs'
                : 'bg-primary-50 text-primary-700 border-primary-100'
            "
          >
            {{ companyName }} Careers
          </span>

          <h1
            class="text-4xl md:text-5xl lg:text-[3.25rem] font-extrabold tracking-tight leading-[1.12]"
            :class="heroCardIsDark ? 'text-white' : 'text-slate-900'"
            :style="headingStyle"
          >
            {{ headingText }}
          </h1>

          <p
            class="text-base md:text-lg leading-relaxed max-w-2xl"
            :class="[
              heroCardIsDark ? 'text-white/85' : 'text-slate-600',
              textAlignment === 'center' ? 'mx-auto' : '',
            ]"
            :style="subheadingStyle"
          >
            {{ subheadingText }}
          </p>

          <HeroSearchForm
            theme-slug="default-theme"
            variant="floating"
            :dark-surface="heroCardIsDark"
            :show-trending-tags="showTrendingTags"
            :centered="textAlignment === 'center'"
            :search-placeholder="searchPlaceholder"
            :location-placeholder="locationPlaceholder"
            :button-text="buttonText || 'Find Jobs'"
            :button-style-variant="buttonStyleVariant"
            :button-style="buttonStyle"
          />

          <div
            v-if="showSecondaryCta"
            class="flex flex-wrap gap-3 pt-1"
            :class="textAlignment === 'center' ? 'justify-center' : ''"
          >
            <NuxtLink
              to="/companies"
              class="px-5 py-2.5 text-xs font-semibold rounded-lg transition border"
              :class="
                heroCardIsDark
                  ? 'bg-white/10 hover:bg-white/20 text-white border-white/25'
                  : 'bg-white hover:bg-slate-50 text-slate-700 border-slate-300'
              "
            >
              {{ secondaryButtonText || 'Explore Hiring Companies' }}
            </NuxtLink>
          </div>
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
  textAlignment,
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
  heading_text: 'Find The Job That Fits Your Life',
  subheading_text:
    'Resume-ready career opportunities and verified employers on one transparent hiring platform.',
  button_text: 'Find Jobs',
  secondary_button_text: 'View Companies',
});

const { companyName } = usePortalNavigation();
</script>
