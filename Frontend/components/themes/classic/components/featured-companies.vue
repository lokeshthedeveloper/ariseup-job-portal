<template>
  <section
    v-if="isVisible"
    class="bg-stone-50 border-b border-stone-200 text-stone-900"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-8']">
      <div :class="sectionHeaderAlignClass(true)">
        <p class="text-xs italic text-primary-700 mb-2">Featured Directory</p>
        <h2
          class="text-3xl md:text-4xl font-serif font-bold text-stone-900 mb-2"
          :style="headingStyle"
        >
          {{ headingText }}
        </h2>
        <div
          class="w-16 border-t border-stone-400 my-3"
          :class="isHeaderCentered(true) ? 'mx-auto' : ''"
        />
        <p class="text-base text-stone-600" :style="subheadingStyle">{{ subheadingText }}</p>
      </div>

      <TopEmployersGrid
        theme-slug="classic"
        :columns="columns || '4'"
        :card-style="cardStyle"
        :card-surface-style="cardSurfaceStyle"
        :card-frame-class="cardFrameClass"
        :show-badges="showBadges"
        :show-industry-pills="showIndustryPills"
        :enable-slider="enableSlider"
        :limit="companiesLimit"
        :logo-size-tokens="logoSizeTokens"
      />

      <div class="text-center pt-2">
        <NuxtLink
          to="/companies"
          class="text-xs font-sans font-bold uppercase tracking-widest text-primary-700 hover:underline"
        >
          View Complete Employer Directory &rarr;
        </NuxtLink>
      </div>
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
  isHeaderCentered,
  sectionHeaderAlignClass,
  cardSurfaceStyle,
  cardFrameClass,
} = useComponentSettings('featured-companies', {
  heading_text: 'Top Hiring Employers',
  subheading_text: 'Respected organizations expanding across functions.',
});
</script>
