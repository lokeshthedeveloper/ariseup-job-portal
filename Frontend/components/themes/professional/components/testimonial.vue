<template>
  <section
    v-if="isVisible"
    class="bg-slate-50 border-b border-slate-200 text-slate-900"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="[containerClass]">
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <div
          class="lg:col-span-4 bg-slate-900 text-white rounded-lg border-t-4 border-t-primary-500 p-8 shadow-md space-y-4"
          :class="isHeaderCentered(false) ? 'text-center' : 'text-left'"
        >
          <p class="text-xs font-bold uppercase tracking-[0.18em] text-primary-300">
            Executive Feedback
          </p>
          <h2 class="text-2xl md:text-3xl font-bold text-white" :style="headingStyle">
            {{ headingText }}
          </h2>
          <p class="text-sm text-slate-300 leading-relaxed" :style="subheadingStyle">
            {{ subheadingText }}
          </p>
        </div>

        <div
          class="lg:col-span-8"
          :class="
            layoutMode === 'featured_slider'
              ? 'flex overflow-x-auto gap-5 pb-2 snap-x'
              : 'space-y-4'
          "
        >
          <div
            v-for="item in testimonials"
            :key="item.name"
            class="bg-white border border-slate-200 border-l-4 border-l-primary-600 rounded-r-lg p-6 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-5"
            :class="[
              layoutMode === 'featured_slider' ? 'min-w-[300px] sm:min-w-[360px] snap-start' : '',
              cardVariantOverrideClass,
              cardFrameClass,
            ]"
            :style="cardSurfaceStyle"
          >
            <div class="space-y-2 flex-1">
              <RatingStars />
              <p class="text-slate-600 text-sm leading-relaxed" :style="subheadingStyle">
                &ldquo;{{ item.quote }}&rdquo;
              </p>
            </div>
            <div
              class="flex items-center gap-3 sm:w-52 shrink-0 sm:border-l sm:border-slate-100 sm:pl-5"
            >
              <div
                class="w-10 h-10 rounded-lg bg-slate-900 text-white font-bold text-xs flex items-center justify-center shrink-0"
              >
                {{ item.initials }}
              </div>
              <div class="min-w-0">
                <h4 class="font-bold text-sm text-slate-900 truncate">{{ item.name }}</h4>
                <p class="text-xs text-slate-500 truncate">{{ item.role }}</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import RatingStars from '~/components/website/shared/RatingStars.vue';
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
  layoutMode,
  spacing,
  isHeaderCentered,
  cardSurfaceStyle,
  cardFrameClass,
  cardVariantOverrideClass,
} = useComponentSettings('testimonial', {
  heading_text: 'Client & Candidate Endorsements',
  subheading_text: 'Proven satisfaction across executive placements and direct hiring.',
});

const { testimonials } = usePortalHighlights();
</script>
