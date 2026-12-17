<template>
  <section
    v-if="isVisible"
    class="bg-white border-b border-slate-200 text-slate-900"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-8']">
      <div :class="splitHeaderWrapClass(false)">
        <div>
          <span class="text-xs font-semibold uppercase tracking-wider text-primary-600">
            Top Employers
          </span>
          <h2 class="text-3xl md:text-4xl font-bold text-slate-900 mt-1 mb-1" :style="headingStyle">
            {{ headingText }}
          </h2>
          <p class="text-sm text-slate-600" :style="subheadingStyle">{{ subheadingText }}</p>
        </div>
        <NuxtLink
          to="/companies"
          class="text-sm font-semibold text-primary-600 hover:underline shrink-0"
        >
          All Employers &rarr;
        </NuxtLink>
      </div>

      <TopEmployersGrid
        theme-slug="default-theme"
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
  splitHeaderWrapClass,
  cardSurfaceStyle,
  cardFrameClass,
} = useComponentSettings('featured-companies', {
  heading_text: 'Top Employers Hiring',
  subheading_text: 'Discover verified hiring companies and explore their latest job openings.',
});
</script>
