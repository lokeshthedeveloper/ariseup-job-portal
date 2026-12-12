<template>
  <section
    v-if="isVisible"
    class="bg-white border-b border-slate-200 text-slate-900"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-8']">
      <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
          <p class="text-xs font-bold uppercase tracking-[0.18em] text-secondary-700 mb-2">
            Verified Employers
          </p>
          <h2 class="text-3xl md:text-4xl font-bold text-slate-900" :style="headingStyle">
            {{ headingText }}
          </h2>
          <p class="text-base text-slate-600 mt-1" :style="subheadingStyle">{{ subheadingText }}</p>
        </div>
        <NuxtLink
          to="/companies"
          class="text-sm font-semibold text-primary-700 hover:underline shrink-0"
        >
          All Partner Firms &rarr;
        </NuxtLink>
      </div>

      <TopEmployersGrid
        theme-slug="professional"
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
  heading_text: 'Top Partner Employers',
  subheading_text: 'Vetted enterprise and consultancy hiring organizations.',
});
</script>
