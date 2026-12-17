<template>
  <section
    v-if="isVisible"
    class="border-b"
    :class="[
      customBgIsLight
        ? 'bg-slate-50 border-slate-200 text-slate-900'
        : 'bg-slate-950 border-slate-800 text-slate-100',
      getSectionSpacingClass(spacing),
      sectionFrameClass,
    ]"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-8']">
      <div
        class="rounded-2xl border px-6 py-5 flex gap-4"
        :class="[
          customBgIsLight ? 'bg-white border-slate-200' : 'bg-slate-900/60 border-slate-800',
          isHeaderCentered(false)
            ? 'flex-col items-center text-center'
            : 'flex-col sm:flex-row sm:items-center justify-between text-left',
        ]"
      >
        <div>
          <span class="text-xs font-mono uppercase tracking-widest text-primary-400">
            Employer Network
          </span>
          <h2
            class="text-2xl md:text-3xl font-bold mt-1"
            :class="customBgIsLight ? 'text-slate-900' : 'text-white'"
            :style="headingStyle"
          >
            {{ headingText }}
          </h2>
          <p
            class="text-sm mt-1"
            :class="customBgIsLight ? 'text-slate-600' : 'text-slate-400'"
            :style="subheadingStyle"
          >
            {{ subheadingText }}
          </p>
        </div>
        <NuxtLink
          to="/companies"
          class="px-4 py-2 rounded-xl border text-xs font-semibold transition shrink-0"
          :class="
            customBgIsLight
              ? 'bg-slate-50 border-slate-300 text-primary-700 hover:border-primary-600'
              : 'bg-slate-950 border-slate-700 hover:border-primary-400 text-primary-300 hover:text-white'
          "
        >
          All Hiring Teams &rarr;
        </NuxtLink>
      </div>

      <TopEmployersGrid
        theme-slug="dark-theme"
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
  customBgIsLight,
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
  heading_text: 'Top Employers Hiring',
  subheading_text: 'Verified hiring teams looking for specialized contributors.',
});
</script>
