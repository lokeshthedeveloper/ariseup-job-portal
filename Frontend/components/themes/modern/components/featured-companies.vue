<template>
  <section
    v-if="isVisible"
    class="bg-white border-b border-zinc-200/80 text-zinc-900"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <!-- Asymmetric Split Showcase: Sticky Header Left, Partner Matrix Right -->
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <div
          class="lg:col-span-4 lg:sticky lg:top-24 space-y-4"
          :class="isHeaderCentered(false) ? 'text-center' : 'text-left'"
        >
          <span
            class="inline-flex px-3 py-1 rounded-full bg-zinc-100 text-xs font-bold text-zinc-700"
          >
            Active Teams
          </span>
          <h2
            class="text-3xl md:text-4xl font-extrabold tracking-tight text-zinc-950"
            :style="headingStyle"
          >
            {{ headingText }}
          </h2>
          <p class="text-sm text-zinc-500 leading-relaxed" :style="subheadingStyle">
            {{ subheadingText }}
          </p>
          <NuxtLink
            to="/companies"
            class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-zinc-950 text-white hover:bg-primary-600 text-xs font-bold transition"
          >
            View All Companies &rarr;
          </NuxtLink>
        </div>

        <div class="lg:col-span-8">
          <TopEmployersGrid
            theme-slug="modern"
            :columns="columns || '2'"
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
  isHeaderCentered,
  cardSurfaceStyle,
  cardFrameClass,
} = useComponentSettings('featured-companies', {
  heading_text: 'Top Employers Hiring Now',
  subheading_text: 'Fast-growing product companies and enterprise teams.',
});
</script>
