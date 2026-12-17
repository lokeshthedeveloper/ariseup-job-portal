<template>
  <section
    v-if="isVisible"
    class="bg-slate-100 border-b border-slate-300 text-slate-900"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-8']">
      <div
        class="flex gap-4 border-b border-slate-300 pb-6"
        :class="
          isHeaderCentered(false)
            ? 'flex-col items-center text-center'
            : 'flex-col md:flex-row md:items-end justify-between text-left'
        "
      >
        <div>
          <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-primary-700 mb-2">
            Employer Directory
          </p>
          <h2 class="text-3xl font-bold text-slate-950" :style="headingStyle">
            {{ headingText }}
          </h2>
          <p class="text-sm text-slate-600 mt-1" :style="subheadingStyle">{{ subheadingText }}</p>
        </div>
        <NuxtLink
          to="/companies"
          class="text-xs font-bold uppercase tracking-wider text-primary-700 hover:underline shrink-0"
        >
          Full Directory &rarr;
        </NuxtLink>
      </div>

      <TopEmployersGrid
        theme-slug="corporate-theme"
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
  heading_text: 'Approved Hiring Employers',
  subheading_text: 'Verified corporate entities and partner departments.',
});
</script>
