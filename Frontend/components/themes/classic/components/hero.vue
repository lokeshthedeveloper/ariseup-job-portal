<template>
  <section
    v-if="isVisible"
    class="border-b border-stone-200/80 text-white relative overflow-hidden"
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
      <div :class="getShowcaseCardClass(bannerAppearance.isDarkSurface)" :style="cardSurfaceStyle">
        <div
          class="max-w-4xl space-y-6"
          :class="isHeaderCentered(true) ? 'text-center mx-auto' : 'text-left'"
        >
          <h1
            class="text-4xl md:text-6xl font-serif font-bold leading-tight"
            :class="heroCardIsDark ? 'text-white' : 'text-stone-900'"
            :style="headingStyle"
          >
            {{ headingText }}
          </h1>
          <div
            class="w-24 border-t-2 border-primary-300"
            :class="isHeaderCentered(true) ? 'mx-auto' : ''"
          />
          <p
            class="text-lg md:text-xl italic leading-relaxed max-w-2xl"
            :class="[
              heroCardIsDark ? 'text-stone-200' : 'text-stone-600',
              isHeaderCentered(true) ? 'mx-auto' : '',
            ]"
            :style="subheadingStyle"
          >
            {{ subheadingText }}
          </p>

          <div class="pt-2">
            <HeroSearchForm
              class="font-sans"
              theme-slug="classic"
              variant="classic"
              :dark-surface="heroCardIsDark"
              :show-trending-tags="showTrendingTags"
              :centered="isHeaderCentered(true)"
              :search-placeholder="searchPlaceholder"
              :location-placeholder="locationPlaceholder"
              :button-text="buttonText || 'Search Directory'"
              :button-style-variant="buttonStyleVariant"
              :button-style="buttonStyle"
            />
          </div>

          <div
            class="pt-4 border-t border-white/15 flex flex-wrap items-center gap-6 text-xs font-sans uppercase tracking-widest text-stone-300"
            :class="isHeaderCentered(true) ? 'justify-center' : 'justify-start'"
          >
            <NuxtLink to="/jobs" class="hover:text-white transition">Browse Positions</NuxtLink>
            <template v-if="showSecondaryCta">
              <span>&bull;</span>
              <NuxtLink to="/companies" class="hover:text-white transition">
                {{ secondaryButtonText || 'Hiring Organizations' }}
              </NuxtLink>
            </template>
            <span>&bull;</span>
            <NuxtLink to="/blog" class="hover:text-white transition">Blog &amp; Insights</NuxtLink>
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
  heading_text: 'Enduring Careers Built on Craft',
  subheading_text:
    'Thoughtfully curated positions from respected organizations committed to long-term excellence.',
  button_text: 'Read Open Roles',
  secondary_button_text: 'View Organizations',
});
</script>
