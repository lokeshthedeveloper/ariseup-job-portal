<template>
  <section
    v-if="isVisible"
    class="relative overflow-hidden border-b border-zinc-200/80 transition-all"
    :class="[
      useSectionBannerSurface ? '' : 'bg-white',
      getHeroPaddingClass(sectionHeight),
      sectionFrameClass,
    ]"
    :style="useSectionBannerSurface ? bannerAppearance.style : frameStyle"
  >
    <PortalHeroPatternLayer
      v-if="useSectionBannerSurface"
      :pattern="bannerAppearance.resolvedPattern"
      :is-dark="bannerAppearance.isDarkSurface"
      :disabled="bannerAppearance.hasBannerImage"
    />
    <div
      v-if="isDirectHeroOverlay"
      aria-hidden="true"
      :style="{ height: 'var(--portal-hero-header-h, 0px)' }"
    />
    <div :class="containerClass">
      <div
        class="rounded-[2rem] p-8 md:p-12 lg:p-14 relative overflow-hidden transition-all"
        :class="[
          cardLayout === 'open' ? '' : 'border shadow-xl shadow-zinc-200/40',
          cardIsDark
            ? isDirectHeroOverlay
              ? 'bg-zinc-950/45 border-white/15 backdrop-blur-md text-white'
              : 'border-zinc-800 text-white'
            : isDirectHeroOverlay
              ? 'bg-white/65 border-zinc-200/80 backdrop-blur-md text-zinc-900'
              : 'border-zinc-200/80 text-zinc-900',
          cardVariantOverrideClass,
          cardFrameClass,
        ]"
        :style="
          useSectionBannerSurface
            ? cardSurfaceStyle
            : { ...bannerAppearance.surfaceStyle, ...cardSurfaceStyle }
        "
      >
        <PortalHeroPatternLayer
          v-if="!useSectionBannerSurface && !cardBgColor && !cardVariantOverrideClass"
          :pattern="bannerAppearance.resolvedPattern"
          :is-dark="bannerAppearance.isDarkSurface"
          :disabled="bannerAppearance.hasBannerImage"
        />
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center relative z-10">
          <div
            class="lg:col-span-7 space-y-6"
            :class="isHeaderCentered(false) ? 'text-center' : 'text-left'"
          >
            <span
              class="inline-flex items-center gap-2 px-3 py-1 rounded-full border text-xs font-bold"
              :class="
                cardIsDark
                  ? 'bg-white/15 border-white/20 text-white'
                  : 'bg-white/90 border-zinc-200 text-zinc-700'
              "
            >
              <span class="w-2 h-2 rounded-full bg-primary-500" />
              {{ companyName }} Hiring Platform
            </span>

            <h1
              class="text-4xl md:text-5xl xl:text-6xl font-extrabold tracking-tight leading-[1.06]"
              :class="cardIsDark ? 'text-white' : 'text-zinc-950'"
              :style="headingStyle"
            >
              {{ headingText }}
            </h1>

            <p
              class="text-base md:text-lg leading-relaxed max-w-2xl"
              :class="[
                cardIsDark ? 'text-white/85' : 'text-zinc-600',
                isHeaderCentered(false) ? 'mx-auto' : '',
              ]"
              :style="subheadingStyle"
            >
              {{ subheadingText }}
            </p>

            <div
              v-if="showTrendingTags && topIndustries.length > 0"
              class="flex flex-wrap items-center gap-2 pt-1"
              :class="isHeaderCentered(false) ? 'justify-center' : ''"
            >
              <span
                class="text-xs font-semibold mr-1"
                :class="cardIsDark ? 'text-white/70' : 'text-zinc-500'"
              >
                Popular Tracks:
              </span>
              <NuxtLink
                v-for="ind in topIndustries.slice(0, 4)"
                :key="ind.id"
                :to="`/jobs?industry_id=${ind.id}`"
                class="px-3 py-1 rounded-full text-xs font-semibold transition border"
                :class="
                  cardIsDark
                    ? 'bg-white/10 border-white/20 text-white hover:bg-white/20'
                    : 'bg-white border-zinc-200 text-zinc-700 hover:border-primary-400 hover:text-primary-700'
                "
              >
                {{ ind.name }}
              </NuxtLink>
            </div>
          </div>

          <div class="lg:col-span-5">
            <div
              class="rounded-3xl p-6 shadow-2xl border backdrop-blur-md space-y-4"
              :class="
                cardIsDark
                  ? 'bg-zinc-950/80 border-white/15 text-white'
                  : 'bg-white/95 border-zinc-200 text-zinc-900'
              "
            >
              <p
                class="text-xs font-bold uppercase tracking-wider"
                :class="cardIsDark ? 'text-primary-300' : 'text-primary-600'"
              >
                Quick Role Discovery
              </p>
              <HeroSearchForm
                theme-slug="modern"
                variant="floating"
                :dark-surface="cardIsDark"
                :stacked="true"
                :show-trending-tags="false"
                :search-placeholder="searchPlaceholder"
                :location-placeholder="locationPlaceholder"
                :button-text="buttonText || 'Find Jobs'"
                :button-style-variant="buttonStyleVariant || 'pill'"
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
import { computed } from 'vue';
import HeroSearchForm from '~/components/website/shared/HeroSearchForm.vue';
import PortalHeroPatternLayer from '~/components/website/shared/PortalHeroPatternLayer.vue';
import { getHeroPaddingClass } from '~/utils/themeTokens';

const {
  isVisible,
  headingText,
  subheadingText,
  buttonText,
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
  frameStyle,
  bannerAppearance,
  showTrendingTags,
  isDirectHeroOverlay,
  cardLayout,
  cardBgColor,
  cardSurfaceStyle,
  cardFrameClass,
  cardVariantOverrideClass,
  heroCardIsDark,
} = useComponentSettings('hero-section', {
  heading_text: 'Faster Path to Your Next Role',
  subheading_text: 'Clean search, verified hiring teams, and transparent application tracking.',
  button_text: 'Search Jobs',
  secondary_button_text: 'Sign Up',
});

const useSectionBannerSurface = computed(
  () => isDirectHeroOverlay.value || cardLayout.value === 'open',
);
const cardIsDark = computed(() =>
  useSectionBannerSurface.value && cardLayout.value === 'open'
    ? bannerAppearance.value.isDarkSurface
    : heroCardIsDark.value,
);

const { companyName } = usePortalNavigation();
const { topIndustries } = usePortalPublicSummary();
</script>
