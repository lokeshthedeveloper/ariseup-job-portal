<template>
  <section v-if="isVisible" class="bg-white border-b border-zinc-200/80 text-zinc-900">
    <TrustPartnersStrip
      v-if="showTrustStrip"
      :dark-strip="false"
      :container-class="containerClass"
    />

    <div :class="[getHeroPaddingClass(sectionHeight), sectionFrameClass]" :style="containerStyle">
      <div :class="[containerClass, 'space-y-10']">
        <BrowseCategoriesGrid
          v-if="showCategoriesGrid"
          theme-slug="modern"
          heading-text="Browse by category"
          subheading-text="Find specialists and high-growth roles across departments."
          :highlight-first-card="true"
        />

        <div
          v-if="showInlineSearch"
          class="border rounded-3xl p-6 md:p-8 transition-all"
          :class="
            bannerAppearance.isDarkSurface
              ? 'border-zinc-800 text-white'
              : 'border-zinc-200/80 text-zinc-950'
          "
          :style="bannerAppearance.style"
        >
          <div class="grid gap-6 items-center lg:grid-cols-12">
            <div class="lg:col-span-5">
              <h2 class="text-xl md:text-2xl font-extrabold" :style="headingStyle">
                {{ headingText }}
              </h2>
              <p
                class="text-sm mt-1"
                :class="bannerAppearance.isDarkSurface ? 'text-white/80' : 'text-zinc-600'"
                :style="subheadingStyle"
              >
                {{ subheadingText }}
              </p>
            </div>
            <div class="lg:col-span-7">
              <HeroSearchForm
                theme-slug="modern"
                variant="floating"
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
  heading_text: 'Search Open Roles',
  subheading_text: 'Filter positions by skill, city, or remote mode.',
  button_text: 'Find Roles',
});

const showInlineSearch = computed(
  () =>
    !isComponentVisible('hero-section', true) ||
    searchPosition.value === 'right' ||
    !showCategoriesGrid.value,
);
</script>
