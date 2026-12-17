<template>
  <section
    v-if="isVisible"
    class="border-b-2 border-slate-300 relative overflow-hidden"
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
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
        <div
          class="bg-white/95 backdrop-blur-sm border border-slate-300 border-t-4 border-t-primary-700 p-8 md:p-10 flex flex-col justify-between space-y-6 transition-all"
          :class="[
            cardLayout === 'wide-card' || cardWidth === 'full' ? 'lg:col-span-12' : 'lg:col-span-8',
            isHeaderCentered(false) ? 'text-center' : 'text-left',
            cardVariantOverrideClass,
            cardFrameClass,
          ]"
          :style="cardSurfaceStyle"
        >
          <div class="space-y-4">
            <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-primary-700">
              {{ companyName }} &middot; Enterprise Recruitment
            </p>
            <h1
              class="text-3xl md:text-5xl font-bold tracking-tight text-slate-950"
              :style="headingStyle"
            >
              {{ headingText }}
            </h1>
            <p
              class="text-base text-slate-600 leading-relaxed max-w-2xl"
              :class="isHeaderCentered(false) ? 'mx-auto' : ''"
              :style="subheadingStyle"
            >
              {{ subheadingText }}
            </p>
          </div>

          <HeroSearchForm
            theme-slug="corporate-theme"
            variant="bordered"
            :show-trending-tags="showTrendingTags"
            :search-placeholder="searchPlaceholder"
            :location-placeholder="locationPlaceholder"
            :button-text="buttonText || 'Search Roles'"
            :button-style-variant="buttonStyleVariant || 'sharp'"
            :button-style="buttonStyle"
          />
        </div>

        <div
          class="lg:col-span-4 bg-slate-900 text-white border border-slate-800 p-7 flex flex-col justify-between gap-6"
        >
          <div class="space-y-3">
            <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-primary-400">
              Portal Access
            </p>
            <nav class="divide-y divide-slate-800 text-xs font-semibold uppercase tracking-wider">
              <NuxtLink
                to="/jobs"
                class="py-3 flex items-center justify-between text-slate-200 hover:text-white transition"
              >
                <span>Open Requisitions</span>
                <span>&rarr;</span>
              </NuxtLink>
              <NuxtLink
                to="/companies"
                class="py-3 flex items-center justify-between text-slate-200 hover:text-white transition"
              >
                <span>Approved Employers</span>
                <span>&rarr;</span>
              </NuxtLink>
              <NuxtLink
                to="/employee/login"
                class="py-3 flex items-center justify-between text-slate-200 hover:text-white transition"
              >
                <span>Candidate Workspace</span>
                <span>&rarr;</span>
              </NuxtLink>
            </nav>
          </div>

          <NuxtLink
            v-if="showSecondaryCta"
            to="/employer/register"
            class="block w-full py-3 bg-primary-700 hover:bg-primary-600 text-center text-xs font-bold uppercase tracking-widest transition"
          >
            {{ secondaryButtonText || 'Employer Registration' }}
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
  cardLayout,
  cardWidth,
  cardSurfaceStyle,
  cardFrameClass,
  cardVariantOverrideClass,
} = useComponentSettings('hero-section', {
  heading_text: 'Enterprise Talent Acquisition Without Friction',
  subheading_text:
    'Structured hiring workflows connecting verified candidates directly with decision makers.',
  button_text: 'Find Jobs',
  secondary_button_text: 'Employer Registration',
});

const { companyName } = usePortalNavigation();
</script>
