<template>
  <section
    v-if="isVisible"
    class="bg-white border-b-4 border-slate-950 text-slate-950"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-8']">
      <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
          <span
            class="inline-block bg-slate-950 text-white px-3 py-1 text-xs font-black uppercase tracking-widest mb-3"
          >
            WHO IS HIRING
          </span>
          <h2
            class="text-3xl md:text-5xl font-black uppercase tracking-tight text-slate-950"
            :style="headingStyle"
          >
            {{ headingText }}
          </h2>
        </div>
        <NuxtLink
          to="/companies"
          class="px-4 py-2 border-4 border-slate-950 bg-amber-300 text-slate-950 text-xs font-black uppercase tracking-wider shrink-0"
        >
          View All &rarr;
        </NuxtLink>
      </div>

      <TopEmployersGrid
        theme-slug="bold"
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
  containerStyle,
  containerClass,
  sectionFrameClass,
  headingStyle,
  columns,
  showBadges,
  showIndustryPills,
  enableSlider,
  companiesLimit,
  cardStyle,
  spacing,
  logoSizeTokens,
} = useComponentSettings('featured-companies', {
  heading_text: 'Top Employers',
  subheading_text: 'Organizations hiring directly through this portal.',
});
</script>
