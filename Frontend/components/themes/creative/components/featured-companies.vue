<template>
  <section
    v-if="isVisible"
    class="bg-white border-b border-primary-100 text-slate-900"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-8']">
      <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
          <span
            class="inline-block px-4 py-1 rounded-full bg-gradient-to-r from-primary-100 to-secondary-100 text-primary-800 text-xs font-extrabold uppercase tracking-wider mb-3"
          >
            Hiring Teams
          </span>
          <h2 class="text-3xl md:text-4xl font-extrabold text-slate-950" :style="headingStyle">
            {{ headingText }}
          </h2>
          <p class="text-base text-slate-600 mt-1" :style="subheadingStyle">
            {{ subheadingText }}
          </p>
        </div>
        <NuxtLink
          to="/companies"
          class="text-sm font-extrabold text-primary-600 hover:underline shrink-0"
        >
          See All Teams &rarr;
        </NuxtLink>
      </div>

      <TopEmployersGrid
        theme-slug="creative"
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
  subheading_text: 'Design studios, product engineering teams, and scaling ventures.',
});
</script>
