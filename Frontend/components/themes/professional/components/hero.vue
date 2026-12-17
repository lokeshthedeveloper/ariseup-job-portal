<template>
  <section
    v-if="isVisible"
    class="text-white border-b border-slate-800 relative overflow-hidden"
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
          class="border-b border-white/15 pb-5 mb-8 flex flex-wrap items-center justify-between gap-4"
        >
          <span
            class="inline-block border-l-4 border-primary-500 pl-3 text-xs font-bold uppercase tracking-[0.2em] text-primary-300"
          >
            {{ companyName }} Executive Portal
          </span>
          <div class="hidden sm:flex items-center gap-6 text-xs font-semibold text-slate-300">
            <NuxtLink to="/jobs" class="hover:text-white transition">Job Board</NuxtLink>
            <NuxtLink v-if="showSecondaryCta" to="/companies" class="hover:text-white transition">
              {{ secondaryButtonText || 'Employers' }}
            </NuxtLink>
            <NuxtLink to="/employer/login" class="hover:text-white transition">
              Recruiter Access
            </NuxtLink>
          </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
          <div
            class="lg:col-span-6 space-y-5"
            :class="isHeaderCentered(false) ? 'text-center' : 'text-left'"
          >
            <h1
              class="text-4xl md:text-5xl font-bold tracking-tight leading-tight"
              :class="heroCardIsDark ? 'text-white' : 'text-slate-900'"
              :style="headingStyle"
            >
              {{ headingText }}
            </h1>
            <p
              class="text-lg text-slate-300 leading-relaxed"
              :class="isHeaderCentered(false) ? '' : 'border-l-2 border-slate-700 pl-4'"
              :style="subheadingStyle"
            >
              {{ subheadingText }}
            </p>
          </div>

          <div class="lg:col-span-6">
            <div
              class="bg-white text-slate-900 rounded-xl p-6 border-l-4 border-l-primary-600 shadow-2xl space-y-3"
            >
              <p class="text-xs font-bold uppercase tracking-wider text-slate-500">
                Executive &amp; Specialist Search
              </p>
              <HeroSearchForm
                theme-slug="professional"
                variant="floating"
                :dark-surface="false"
                :stacked="true"
                :show-trending-tags="showTrendingTags"
                :search-placeholder="searchPlaceholder"
                :location-placeholder="locationPlaceholder"
                :button-text="buttonText || 'Search Roles'"
                :button-style-variant="buttonStyleVariant"
                :button-style="buttonStyle"
              />
            </div>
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
  heading_text: 'Strategic Careers & Executive Hiring',
  subheading_text:
    'Trusted recruitment platform connecting qualified professionals with industry leaders.',
  button_text: 'Browse Positions',
  secondary_button_text: 'Employer Portal',
});

const { companyName } = usePortalNavigation();
</script>
