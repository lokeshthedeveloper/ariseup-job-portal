<template>
  <section
    v-if="isVisible"
    class="bg-slate-950 border-b border-slate-800 text-slate-100"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-8']">
      <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
          <span class="text-xs font-bold uppercase tracking-widest text-primary-400">
            Employer Network
          </span>
          <h2 class="text-3xl md:text-4xl font-bold text-white mt-2 mb-1" :style="headingStyle">
            {{ headingText }}
          </h2>
          <p class="text-sm text-slate-400" :style="subheadingStyle">{{ subheadingText }}</p>
        </div>
        <NuxtLink
          to="/companies"
          class="text-sm font-semibold text-primary-400 hover:text-white transition shrink-0"
        >
          All Hiring Teams &rarr;
        </NuxtLink>
      </div>

      <TopEmployersGrid
        theme-slug="dark-theme"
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
  heading_text: 'Top Employers Hiring',
  subheading_text: 'Verified hiring teams looking for specialized contributors.',
});
</script>
