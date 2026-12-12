<template>
  <section v-if="isVisible" class="bg-white border-b border-slate-100 text-slate-800">
    <TrustPartnersStrip
      v-if="showTrustStrip"
      :dark-strip="false"
      :container-class="containerClass"
    />

    <div :class="[getHeroPaddingClass(sectionHeight), sectionFrameClass]" :style="containerStyle">
      <div :class="[containerClass, 'space-y-10']">
        <BrowseCategoriesGrid
          v-if="showCategoriesGrid"
          theme-slug="light-theme"
          heading-text="Browse by category"
          subheading-text="Curated teams across core industries."
          :highlight-first-card="false"
        />

        <div
          v-if="showInlineSearch"
          class="rounded-3xl p-6 md:p-8 border transition-all"
          :class="
            bannerAppearance.isDarkSurface
              ? 'border-white/15 text-white'
              : 'border-slate-200 text-slate-900'
          "
          :style="bannerAppearance.style"
        >
          <div class="grid gap-6 items-center lg:grid-cols-12">
            <div class="lg:col-span-5">
              <h2 class="text-xl md:text-2xl font-bold" :style="headingStyle">
                {{ headingText }}
              </h2>
              <p class="text-sm opacity-80 mt-1" :style="subheadingStyle">{{ subheadingText }}</p>
            </div>
            <div class="lg:col-span-7">
              <HeroSearchForm
                theme-slug="light-theme"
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
  heading_text: 'Search By Department',
  subheading_text: 'Filter direct roles without clutter.',
  button_text: 'Search Jobs',
});

const showInlineSearch = computed(
  () =>
    !isComponentVisible('hero-section', true) ||
    searchPosition.value === 'right' ||
    !showCategoriesGrid.value,
);
</script>
