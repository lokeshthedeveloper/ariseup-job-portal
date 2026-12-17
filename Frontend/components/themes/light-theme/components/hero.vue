<template>
  <section
    v-if="isVisible"
    class="relative overflow-hidden transition-all"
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
        class="rounded-[2.75rem] p-8 md:p-14 shadow-lg border relative overflow-hidden transition-all"
        :class="[
          bannerAppearance.hasBannerImage
            ? 'bg-slate-950/70 backdrop-blur-md border-white/15 text-white'
            : bannerAppearance.isDarkSurface
              ? 'bg-slate-950/55 backdrop-blur-md border-white/15 text-white'
              : 'bg-white/75 backdrop-blur-md border-sky-100 text-slate-800',
          cardVariantOverrideClass,
          cardFrameClass,
        ]"
        :style="cardSurfaceStyle"
      >
        <PortalHeroPatternLayer
          v-if="cardLayout !== 'open'"
          :pattern="bannerAppearance.resolvedPattern"
          :is-dark="heroCardIsDark"
          :disabled="bannerAppearance.hasBannerImage || Boolean(cardBgColor)"
        />
        <div
          v-if="cardLayout !== 'open'"
          class="pointer-events-none absolute -top-24 -right-24 w-72 h-72 rounded-full border-[28px] border-primary-100/60"
        />
        <div
          v-if="cardLayout !== 'open'"
          class="pointer-events-none absolute -bottom-20 -left-20 w-56 h-56 rounded-full border-[20px] border-secondary-100/50"
        />

        <div
          class="relative z-10 space-y-6"
          :class="[
            cardLayout === 'split-card' ? 'max-w-none' : 'max-w-3xl',
            isHeaderCentered(true) ? 'text-center mx-auto' : 'text-left',
          ]"
        >
          <span
            class="inline-block px-4 py-1 rounded-full text-xs font-semibold"
            :class="
              heroCardIsDark
                ? 'bg-white/15 text-white'
                : 'bg-sky-50 text-primary-600 border border-sky-100'
            "
          >
            {{ companyName }} Hiring Hub
          </span>

          <h1
            class="text-4xl md:text-5xl font-semibold tracking-tight leading-tight"
            :class="heroCardIsDark ? 'text-white' : 'text-slate-900'"
            :style="headingStyle"
          >
            {{ headingText }}
          </h1>

          <p
            class="text-base md:text-lg leading-relaxed max-w-2xl"
            :class="[
              heroCardIsDark ? 'text-slate-200' : 'text-slate-500',
              isHeaderCentered(true) ? 'mx-auto' : '',
            ]"
            :style="subheadingStyle"
          >
            {{ subheadingText }}
          </p>

          <HeroSearchForm
            theme-slug="light-theme"
            variant="pill"
            :dark-surface="heroCardIsDark"
            :show-trending-tags="showTrendingTags"
            :centered="isHeaderCentered(true)"
            :search-placeholder="searchPlaceholder"
            :location-placeholder="locationPlaceholder"
            :button-text="buttonText || 'Search Jobs'"
            :button-style-variant="buttonStyleVariant || 'pill'"
            :button-style="buttonStyle"
          />

          <div
            class="pt-4 border-t flex flex-wrap items-center gap-2.5"
            :class="[
              heroCardIsDark ? 'border-white/15' : 'border-slate-100',
              isHeaderCentered(true) ? 'justify-center' : 'justify-start',
            ]"
          >
            <NuxtLink
              to="/jobs?work_mode=remote"
              class="px-4 py-1.5 rounded-full text-xs font-medium transition border"
              :class="
                heroCardIsDark
                  ? 'bg-white/10 border-white/20 text-white hover:bg-white/20'
                  : 'bg-sky-50/70 border-sky-100 text-slate-700 hover:border-primary-300'
              "
            >
              Remote Roles
            </NuxtLink>
            <NuxtLink
              to="/jobs?employment_type=full_time"
              class="px-4 py-1.5 rounded-full text-xs font-medium transition border"
              :class="
                heroCardIsDark
                  ? 'bg-white/10 border-white/20 text-white hover:bg-white/20'
                  : 'bg-sky-50/70 border-sky-100 text-slate-700 hover:border-primary-300'
              "
            >
              Full Time
            </NuxtLink>
            <NuxtLink
              v-if="showSecondaryCta"
              to="/companies"
              class="px-4 py-1.5 rounded-full text-xs font-medium transition border"
              :class="
                heroCardIsDark
                  ? 'bg-white/10 border-white/20 text-white hover:bg-white/20'
                  : 'bg-sky-50/70 border-sky-100 text-slate-700 hover:border-primary-300'
              "
            >
              {{ secondaryButtonText || 'Verified Companies' }}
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
  isHeaderCentered,
  containerClass,
  sectionFrameClass,
  sectionHeight,
  buttonStyleVariant,
  bannerAppearance,
  showTrendingTags,
  showSecondaryCta,
  isDirectHeroOverlay,
  cardLayout,
  cardBgColor,
  cardSurfaceStyle,
  cardFrameClass,
  cardVariantOverrideClass,
  heroCardIsDark,
} = useComponentSettings('hero-section', {
  heading_text: 'Search Your Dream Career',
  subheading_text: 'Explore verified opportunities from respected teams hiring across industries.',
  button_text: 'Browse Jobs',
});

const { companyName } = usePortalNavigation();
</script>
