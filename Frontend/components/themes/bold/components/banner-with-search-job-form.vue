<template>
  <section v-if="isVisible" class="bg-amber-50/40 border-b-4 border-slate-950 text-slate-950">
    <TrustPartnersStrip
      v-if="showTrustStrip"
      :dark-strip="true"
      :container-class="containerClass"
    />

    <div :class="[getHeroPaddingClass(sectionHeight), sectionFrameClass]" :style="containerStyle">
      <div :class="[containerClass, 'space-y-10']">
        <BrowseCategoriesGrid
          v-if="showCategoriesGrid"
          theme-slug="bold"
          heading-text="Browse by specialty"
          subheading-text="Pick your discipline and inspect every live role."
          :highlight-first-card="false"
        />

        <div
          v-if="showInlineSearch"
          class="border-4 border-slate-950 p-6 md:p-8 shadow-[8px_8px_0px_0px_rgba(15,23,42,1)] text-white"
          :style="bannerAppearance.style"
        >
          <div class="grid gap-6 items-center lg:grid-cols-12">
            <div class="lg:col-span-5">
              <h2 class="text-xl md:text-2xl font-black uppercase text-white" :style="headingStyle">
                {{ headingText }}
              </h2>
              <p class="text-sm font-medium text-white/85 mt-1" :style="subheadingStyle">
                {{ subheadingText }}
              </p>
            </div>
            <div class="lg:col-span-7">
              <HeroSearchForm
                theme-slug="bold"
                variant="brutalist"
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
  heading_text: 'Cut the Noise. Find the Role.',
  subheading_text: 'Search live openings by role, skill, or city in seconds.',
  button_text: 'Search Now',
});

const showInlineSearch = computed(
  () =>
    !isComponentVisible('hero-section', true) ||
    searchPosition.value === 'right' ||
    !showCategoriesGrid.value,
);
</script>
