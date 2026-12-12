<template>
  <section
    v-if="isVisible"
    class="bg-stone-50 border-b border-stone-200 text-stone-900"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-8']">
      <div class="text-center max-w-2xl mx-auto">
        <p class="text-xs italic text-primary-700 mb-2">Featured Directory</p>
        <h2
          class="text-3xl md:text-4xl font-serif font-bold text-stone-900 mb-2"
          :style="headingStyle"
        >
          {{ headingText }}
        </h2>
        <p class="text-base text-stone-600" :style="subheadingStyle">{{ subheadingText }}</p>
      </div>

      <TopEmployersGrid
        theme-slug="classic"
        :columns="columns || '4'"
        :card-style="cardStyle"
        :show-badges="showBadges"
        :show-industry-pills="showIndustryPills"
        :enable-slider="enableSlider"
        :limit="companiesLimit"
        :logo-size-tokens="logoSizeTokens"
      />
    </div>
  </section>
</template>

<script setup lang="ts">
import TopEmployersGrid from '~/components/website/shared/TopEmployersGrid.vue';
import { getSectionSpacingClass } from '~/utils/themeTokens';

const {
  isVisible,
  headingText,
  subheadingText,
  containerStyle,
  containerClass,
  sectionFrameClass,
  headingStyle,
  subheadingStyle,
  columns,
  showBadges,
  showIndustryPills,
  enableSlider,
  companiesLimit,
  cardStyle,
  spacing,
  logoSizeTokens,
} = useComponentSettings('featured-companies', {
  heading_text: 'Top Hiring Employers',
  subheading_text: 'Respected organizations expanding across functions.',
});
</script>
