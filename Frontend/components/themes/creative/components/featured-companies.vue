<template>
  <section
    v-if="isVisible"
    class="bg-white border-b border-primary-100 text-slate-900"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-8']">
      <div :class="sectionHeaderAlignClass(true)">
        <span
          class="inline-block px-4 py-1 rounded-full bg-gradient-to-r from-primary-100 to-secondary-100 text-primary-800 text-xs font-extrabold uppercase tracking-wider mb-3"
        >
          Hiring Teams
        </span>
        <h2 class="text-3xl md:text-4xl font-extrabold text-slate-950" :style="headingStyle">
          {{ headingText }}
        </h2>
        <p class="text-base text-slate-600 mt-2" :style="subheadingStyle">
          {{ subheadingText }}
        </p>
      </div>

      <TopEmployersGrid
        theme-slug="creative"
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

      <div class="text-center">
        <NuxtLink
          to="/companies"
          class="inline-flex items-center gap-2 px-6 py-2.5 rounded-2xl bg-gradient-to-r from-primary-600 to-secondary-600 text-white text-xs font-extrabold shadow-md hover:opacity-95 transition"
        >
          Explore All Hiring Studios &rarr;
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
  sectionHeaderAlignClass,
  cardSurfaceStyle,
  cardFrameClass,
} = useComponentSettings('featured-companies', {
  heading_text: 'Top Employers Hiring',
  subheading_text: 'Design studios, product engineering teams, and scaling ventures.',
});
</script>
