<template>
  <section
    v-if="isVisible"
    class="bg-sky-50/40 text-slate-800"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-8']">
      <div :class="sectionHeaderAlignClass(true)">
        <span
          class="inline-block px-4 py-1 rounded-full bg-white border border-slate-200 text-xs font-medium text-primary-600 mb-3"
        >
          Hiring Now
        </span>
        <h2 class="text-3xl md:text-4xl font-semibold text-slate-800 mb-2" :style="headingStyle">
          {{ headingText }}
        </h2>
        <p class="text-base text-slate-500" :style="subheadingStyle">{{ subheadingText }}</p>
      </div>

      <TopEmployersGrid
        theme-slug="light-theme"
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
  sectionHeaderAlignClass,
  cardSurfaceStyle,
  cardFrameClass,
} = useComponentSettings('featured-companies', {
  heading_text: 'Top Employers',
  subheading_text: 'Vetted companies actively building teams across roles.',
});
</script>
