<template>
  <section
    v-if="isVisible"
    class="bg-gradient-to-br from-primary-50/60 via-white to-secondary-50/60 border-b border-primary-100 text-slate-900"
  >
    <TrustPartnersStrip
      v-if="showTrustStrip"
      :dark-strip="true"
      :container-class="containerClass"
    />

    <div :class="[getHeroPaddingClass(sectionHeight), sectionFrameClass]" :style="containerStyle">
      <div :class="[containerClass, 'space-y-10']">
        <BrowseCategoriesGrid
          v-if="showCategoriesGrid"
          theme-slug="creative"
          heading-text="Discover roles across disciplines"
          subheading-text="Creative, product, engineering, and business tracks."
          :highlight-first-card="true"
        />

        <div
          v-if="showInlineSearch"
          class="rounded-[2rem] p-6 md:p-8 border-2 border-primary-100 shadow-lg"
          :class="bannerAppearance.isDarkSurface ? 'text-white border-white/20' : 'text-slate-950'"
          :style="bannerAppearance.style"
        >
          <div class="grid gap-6 items-center lg:grid-cols-12">
            <div class="lg:col-span-5">
              <h2 class="text-xl md:text-2xl font-extrabold" :style="headingStyle">
                {{ headingText }}
              </h2>
              <p
                class="text-sm mt-1"
                :class="bannerAppearance.isDarkSurface ? 'text-white/85' : 'text-slate-600'"
                :style="subheadingStyle"
              >
                {{ subheadingText }}
              </p>
            </div>
            <div class="lg:col-span-7">
              <HeroSearchForm
                theme-slug="creative"
                variant="pill"
                :dark-surface="bannerAppearance.isDarkSurface"
                :stacked="searchLayout === 'stacked'"
                :show-trending-tags="showTrendingTags"
                :search-placeholder="searchPlaceholder"
                :location-placeholder="locationPlaceholder"
                :button-text="buttonText"
                :input-style="inputStyle"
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
import BrowseCategoriesGrid from '~/components/website/shared/BrowseCategoriesGrid.vue';
import HeroSearchForm from '~/components/website/shared/HeroSearchForm.vue';
import TrustPartnersStrip from '~/components/website/shared/TrustPartnersStrip.vue';
import { getHeroPaddingClass } from '~/utils/themeTokens';

const { isComponentVisible } = useThemeConfig();

const {
  isVisible,
  headingText,
  subheadingText,
  buttonText,
  searchPlaceholder,
  locationPlaceholder,
  containerStyle,
  containerClass,
  sectionFrameClass,
  headingStyle,
  subheadingStyle,
  buttonStyle,
  searchPosition,
  inputStyle,
  searchLayout,
  sectionHeight,
  buttonStyleVariant,
  bannerAppearance,
  showCategoriesGrid,
  showTrustStrip,
  showTrendingTags,
} = useComponentSettings('banner-with-search-job-form', {
  heading_text: 'Find Your Creative Match',
  subheading_text: 'Search forward-thinking companies and roles tailored to your craft.',
  button_text: 'Find Jobs',
});

const showInlineSearch = computed(
  () =>
    !isComponentVisible('hero-section', true) ||
    searchPosition.value === 'right' ||
    !showCategoriesGrid.value,
);
</script>
