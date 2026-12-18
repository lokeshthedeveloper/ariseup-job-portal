<template>
  <section
    v-if="isVisible"
    class="relative overflow-hidden transition-all"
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
      <div
        class="rounded-[2.5rem] p-8 md:p-14 relative overflow-hidden transition-all"
        :class="[
          cardLayout === 'open'
            ? ''
            : hasSurfaceOverride
              ? 'border-2 shadow-2xl'
              : bannerAppearance.isDarkSurface
                ? 'bg-slate-950/60 border-2 border-white/20 backdrop-blur-md shadow-2xl text-white'
                : 'bg-gradient-to-br from-primary-700/90 via-secondary-700/90 to-slate-900/95 border-2 border-primary-500/20 shadow-2xl text-white',
          hasSurfaceOverride ? (cardIsDark ? 'text-white' : 'text-slate-900') : '',
          cardVariantOverrideClass,
          cardFrameClass,
        ]"
        :style="cardSurfaceStyle"
      >
        <PortalHeroPatternLayer
          v-if="!hasSurfaceOverride"
          :pattern="bannerAppearance.resolvedPattern"
          :is-dark="cardIsDark"
          :disabled="bannerAppearance.hasBannerImage"
        />
        <div
          v-if="cardIsDark"
          class="pointer-events-none absolute -top-24 -right-24 w-72 h-72 rounded-full bg-white/10 blur-2xl"
        />

        <div class="relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
          <div
            class="lg:col-span-8 space-y-6"
            :class="isHeaderCentered(false) ? 'text-center' : 'text-left'"
          >
            <span
              class="inline-block px-4 py-1.5 rounded-full backdrop-blur-xs text-xs font-extrabold uppercase tracking-[0.2em]"
              :class="
                cardIsDark
                  ? 'bg-white/15 text-white'
                  : 'bg-primary-50 border border-primary-200 text-primary-700'
              "
            >
              {{ companyName }} Talent Studio
            </span>
            <h1
              class="text-4xl md:text-6xl font-extrabold tracking-tight leading-tight"
              :class="cardIsDark ? 'text-white' : 'text-slate-950'"
              :style="headingStyle"
            >
              {{ headingText }}
            </h1>
            <p
              class="text-lg leading-relaxed max-w-2xl"
              :class="[
                cardIsDark ? 'text-white/85' : 'text-slate-600',
                isHeaderCentered(false) ? 'mx-auto' : '',
              ]"
              :style="subheadingStyle"
            >
              {{ subheadingText }}
            </p>

            <HeroSearchForm
              theme-slug="creative"
              variant="pill"
              :dark-surface="cardIsDark"
              :show-trending-tags="showTrendingTags"
              :search-placeholder="searchPlaceholder"
              :location-placeholder="locationPlaceholder"
              :button-text="buttonText || 'Search Roles'"
              :button-style-variant="buttonStyleVariant || 'pill'"
              :button-style="buttonStyle"
            />
          </div>

          <div class="lg:col-span-4 space-y-4">
            <NuxtLink
              to="/employee/register"
              class="block p-6 rounded-3xl border backdrop-blur-md transition group"
              :class="
                cardIsDark
                  ? 'bg-white/15 hover:bg-white/20 border-white/25'
                  : 'bg-slate-900 text-white hover:bg-slate-800 border-slate-900 shadow-lg'
              "
            >
              <span class="text-[11px] font-extrabold uppercase tracking-widest text-primary-200">
                For Candidates
              </span>
              <h3 class="text-lg font-extrabold text-white mt-1">Build Reusable Resume &rarr;</h3>
              <p class="text-xs text-white/80 mt-1">
                One verified profile for instant applications and tracking.
              </p>
            </NuxtLink>

            <NuxtLink
              to="/employer/register"
              class="block p-6 rounded-3xl bg-white text-slate-900 hover:bg-primary-50 shadow-xl transition group"
            >
              <span class="text-[11px] font-extrabold uppercase tracking-widest text-primary-700">
                For Hiring Teams
              </span>
              <h3 class="text-lg font-extrabold text-slate-950 mt-1">Publish Open Roles &rarr;</h3>
              <p class="text-xs text-slate-600 mt-1">
                Screen applicants and manage interview rounds effortlessly.
              </p>
            </NuxtLink>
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
  heading_text: 'Work Where Your Ambition Thrives',
  subheading_text:
    'Discover inspiring careers, creative teams, and remote-first companies built around growth.',
  button_text: 'Explore Jobs',
  secondary_button_text: 'Create Account',
});

const hasSurfaceOverride = computed(
  () =>
    cardLayout.value === 'open' ||
    Boolean(cardBgColor.value) ||
    Boolean(cardVariantOverrideClass.value),
);
const cardIsDark = computed(() => {
  if (cardLayout.value === 'open') return bannerAppearance.value.isDarkSurface;
  if (!hasSurfaceOverride.value) return true;
  return heroCardIsDark.value;
});

const { companyName } = usePortalNavigation();
</script>
