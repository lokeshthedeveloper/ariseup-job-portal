<template>
  <section
    v-if="isVisible"
    class="bg-white border-b-4 border-slate-950 text-slate-950"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-8']">
      <div
        class="bg-amber-300 border-4 border-slate-950 p-6 shadow-[6px_6px_0px_0px_rgba(15,23,42,1)] flex gap-4"
        :class="
          isHeaderCentered(false)
            ? 'flex-col items-center text-center'
            : 'flex-col sm:flex-row sm:items-center justify-between text-left'
        "
      >
        <div>
          <span
            class="inline-block bg-slate-950 text-white px-2.5 py-0.5 text-[11px] font-black uppercase tracking-widest mb-2"
          >
            WHO IS HIRING
          </span>
          <h2
            class="text-3xl md:text-4xl font-black uppercase tracking-tight text-slate-950"
            :style="headingStyle"
          >
            {{ headingText }}
          </h2>
          <p
            v-if="subheadingText"
            class="text-sm font-bold text-slate-900 mt-1"
            :style="subheadingStyle"
          >
            {{ subheadingText }}
          </p>
        </div>
        <NuxtLink
          to="/companies"
          class="px-5 py-2.5 border-4 border-slate-950 bg-white hover:bg-slate-950 hover:text-white text-slate-950 text-xs font-black uppercase tracking-wider shrink-0 transition"
        >
          View All &rarr;
        </NuxtLink>
      </div>

      <TopEmployersGrid
        theme-slug="bold"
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
  heading_text: 'Top Employers',
  subheading_text: 'Organizations hiring directly through this portal.',
});
</script>
