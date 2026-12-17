<template>
  <section
    v-if="isVisible"
    class="bg-white text-slate-800"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div :class="[sectionHeaderAlignClass(true), 'mb-10']">
        <span
          class="inline-block px-4 py-1 rounded-full bg-sky-50 text-primary-600 text-xs font-medium mb-3"
        >
          Stories
        </span>
        <h2 class="text-3xl md:text-4xl font-semibold text-slate-800 mb-3" :style="headingStyle">
          {{ headingText }}
        </h2>
        <p class="text-base text-slate-500" :style="subheadingStyle">
          {{ subheadingText }}
        </p>
      </div>

      <!-- Wide Pastel Conversation Strips -->
      <div
        :class="
          layoutMode === 'featured_slider'
            ? 'flex overflow-x-auto gap-5 pb-2 snap-x'
            : 'max-w-4xl mx-auto space-y-4'
        "
      >
        <div
          v-for="(item, idx) in testimonials"
          :key="item.name"
          class="rounded-[2rem] border p-6 md:p-7 flex flex-col sm:flex-row sm:items-center justify-between gap-5"
          :class="[
            idx % 2 === 0 ? 'bg-sky-50/70 border-sky-100' : 'bg-rose-50/60 border-rose-100',
            layoutMode === 'featured_slider' ? 'min-w-[320px] sm:min-w-[440px] snap-start' : '',
            cardVariantOverrideClass,
            cardFrameClass,
          ]"
          :style="cardSurfaceStyle"
        >
          <div class="flex items-center gap-4 shrink-0 sm:w-56">
            <div
              class="w-12 h-12 rounded-full bg-white border border-slate-200 text-primary-600 font-semibold text-sm flex items-center justify-center shrink-0 shadow-2xs"
            >
              {{ item.initials }}
            </div>
            <div class="min-w-0">
              <h4 class="font-semibold text-sm text-slate-900 truncate">{{ item.name }}</h4>
              <p class="text-xs text-slate-500 truncate">{{ item.role }}</p>
              <div class="mt-1"><RatingStars /></div>
            </div>
          </div>

          <p
            class="text-slate-700 text-sm md:text-base leading-relaxed flex-1 sm:border-l sm:border-slate-200/70 sm:pl-6"
            :style="subheadingStyle"
          >
            &ldquo;{{ item.quote }}&rdquo;
          </p>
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
  sectionHeaderAlignClass,
  cardSurfaceStyle,
  cardFrameClass,
  cardVariantOverrideClass,
} = useComponentSettings('testimonial', {
  heading_text: 'Member Perspectives',
  subheading_text: 'Calm, respectful hiring stories from across the network.',
});

const { testimonials } = usePortalHighlights();
</script>
