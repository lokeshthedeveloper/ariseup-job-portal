<template>
  <section
    v-if="isVisible"
    class="bg-white border-b border-zinc-200/80 text-zinc-900"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-8']">
      <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
          <span
            class="inline-flex px-3 py-1 rounded-full bg-zinc-100 text-xs font-bold text-zinc-700 mb-3"
          >
            Active Teams
          </span>
          <h2
            class="text-3xl md:text-4xl font-extrabold tracking-tight text-zinc-950"
            :style="headingStyle"
          >
            {{ headingText }}
          </h2>
          <p class="text-base text-zinc-500 mt-1" :style="subheadingStyle">{{ subheadingText }}</p>
        </div>
        <NuxtLink
          to="/companies"
          class="text-xs font-bold text-zinc-900 hover:text-primary-600 transition shrink-0"
        >
          View All Companies &rarr;
        </NuxtLink>
      </div>

      <TopEmployersGrid
        theme-slug="modern"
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
  heading_text: 'Top Employers Hiring Now',
  subheading_text: 'Fast-growing product companies and enterprise teams.',
});
</script>
