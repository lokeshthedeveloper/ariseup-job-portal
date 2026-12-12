<template>
  <section v-if="isVisible" class="bg-slate-50 border-b border-slate-300 text-slate-900">
    <TrustPartnersStrip
      v-if="showTrustStrip"
      :dark-strip="true"
      :container-class="containerClass"
    />

    <div :class="[getHeroPaddingClass(sectionHeight), sectionFrameClass]" :style="containerStyle">
      <div :class="[containerClass, 'space-y-10']">
        <BrowseCategoriesGrid
          v-if="showCategoriesGrid"
          theme-slug="corporate-theme"
          heading-text="Browse by department"
          subheading-text="Authorized openings structured across business units."
          :highlight-first-card="false"
        />

        <div
          v-if="showInlineSearch"
          class="border border-slate-300 border-t-4 border-t-primary-700 p-6 md:p-8"
          :class="bannerAppearance.isDarkSurface ? 'text-white' : 'text-slate-950'"
          :style="bannerAppearance.style"
        >
          <div class="grid gap-6 items-center lg:grid-cols-12">
            <div class="lg:col-span-5">
              <h2 class="text-xl md:text-2xl font-bold" :style="headingStyle">
                {{ headingText }}
              </h2>
              <p
                class="text-sm mt-1"
                :class="bannerAppearance.isDarkSurface ? 'text-white/80' : 'text-slate-600'"
                :style="subheadingStyle"
              >
                {{ subheadingText }}
              </p>
            </div>
            <div class="lg:col-span-7">
              <HeroSearchForm
                theme-slug="corporate-theme"
                variant="bordered"
                :dark-surface="bannerAppearance.isDarkSurface"
                :stacked="searchLayout === 'stacked'"
                :show-trending-tags="showTrendingTags"
                :search-placeholder="searchPlaceholder"
                :location-placeholder="locationPlaceholder"
                :button-text="buttonText"
                :input-style="inputStyle"
                :button-style-variant="buttonStyleVariant || 'sharp'"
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
  heading_text: 'Directory Requisition Search',
  subheading_text: 'Direct enterprise role matching.',
  button_text: 'Search',
});

const showInlineSearch = computed(
  () =>
    !isComponentVisible('hero-section', true) ||
    searchPosition.value === 'right' ||
    !showCategoriesGrid.value,
);
</script>
