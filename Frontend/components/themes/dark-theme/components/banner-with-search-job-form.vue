<template>
  <section v-if="isVisible" class="bg-slate-900 border-b border-slate-800 text-slate-100">
    <TrustPartnersStrip
      v-if="showTrustStrip"
      :is-dark="true"
      :dark-strip="false"
      :container-class="containerClass"
    />

    <div :class="[getHeroPaddingClass(sectionHeight), sectionFrameClass]" :style="containerStyle">
      <div :class="[containerClass, 'space-y-10']">
        <BrowseCategoriesGrid
          v-if="showCategoriesGrid"
          theme-slug="dark-theme"
          heading-text="Browse by category"
          subheading-text="Explore technical, design, and operational tracks."
          :highlight-first-card="false"
        />

        <div
          v-if="showInlineSearch"
          class="rounded-2xl p-6 md:p-8 border border-slate-800 bg-slate-950/80"
          :style="bannerAppearance.style"
        >
          <div class="grid gap-6 items-center lg:grid-cols-12">
            <div class="lg:col-span-5">
              <h2 class="text-xl md:text-2xl font-bold text-white" :style="headingStyle">
                {{ headingText }}
              </h2>
              <p class="text-sm text-slate-400 mt-1" :style="subheadingStyle">
                {{ subheadingText }}
              </p>
            </div>
            <div class="lg:col-span-7">
              <HeroSearchForm
                theme-slug="dark-theme"
                variant="glass"
                :dark-surface="true"
                :stacked="searchLayout === 'stacked'"
                :show-trending-tags="showTrendingTags"
                :search-placeholder="searchPlaceholder"
                :location-placeholder="locationPlaceholder"
                :button-text="buttonText"
                :input-style="inputStyle"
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
  heading_text: 'Search Open Positions',
  subheading_text: 'Filter engineering, product, operations, and leadership roles instantly.',
  button_text: 'Find Jobs',
});

const showInlineSearch = computed(
  () =>
    !isComponentVisible('hero-section', true) ||
    searchPosition.value === 'right' ||
    !showCategoriesGrid.value,
);
</script>
