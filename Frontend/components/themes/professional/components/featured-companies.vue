<template>
  <section
    v-if="isVisible"
    class="bg-white border-b border-slate-200 text-slate-900"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-8']">
      <div
        class="bg-slate-900 text-white rounded-lg border-l-4 border-l-primary-500 p-6 md:p-8 flex gap-4"
        :class="
          isHeaderCentered(false)
            ? 'flex-col items-center text-center'
            : 'flex-col sm:flex-row sm:items-center justify-between text-left'
        "
      >
        <div>
          <p class="text-xs font-bold uppercase tracking-[0.18em] text-primary-300 mb-1.5">
            Verified Employers
          </p>
          <h2 class="text-2xl md:text-3xl font-bold text-white" :style="headingStyle">
            {{ headingText }}
          </h2>
          <p class="text-sm text-slate-300 mt-1" :style="subheadingStyle">{{ subheadingText }}</p>
        </div>
        <NuxtLink
          to="/companies"
          class="px-5 py-2.5 rounded-lg bg-primary-600 hover:bg-primary-500 text-white text-xs font-bold shrink-0 transition"
        >
          All Partner Firms &rarr;
        </NuxtLink>
      </div>

      <TopEmployersGrid
        theme-slug="professional"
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
  isHeaderCentered,
  cardSurfaceStyle,
  cardFrameClass,
} = useComponentSettings('featured-companies', {
  heading_text: 'Top Partner Employers',
  subheading_text: 'Vetted enterprise and consultancy hiring organizations.',
});
</script>
