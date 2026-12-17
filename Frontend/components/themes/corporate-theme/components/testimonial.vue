<template>
  <section
    v-if="isVisible"
    class="bg-white border-b border-slate-300 text-slate-900"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="[containerClass]">
      <div
        class="border-b-2 border-slate-900 pb-5 mb-0 flex gap-4"
        :class="
          isHeaderCentered(false)
            ? 'flex-col items-center text-center'
            : 'flex-col md:flex-row md:items-end justify-between text-left'
        "
      >
        <div>
          <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-primary-700 mb-1.5">
            Client Endorsements
          </p>
          <h2 class="text-3xl font-bold text-slate-950" :style="headingStyle">
            {{ headingText }}
          </h2>
        </div>
        <p class="text-sm text-slate-600 max-w-md" :style="subheadingStyle">
          {{ subheadingText }}
        </p>
      </div>

      <!-- Hairline Formal Audit Table Matrix -->
      <div
        class="bg-slate-300 border-x border-b border-slate-300 gap-px"
        :class="
          layoutMode === 'featured_slider'
            ? 'flex overflow-x-auto snap-x'
            : layoutMode === 'compact' || layoutMode === 'list'
              ? 'grid grid-cols-1'
              : 'grid grid-cols-1 md:grid-cols-3'
        "
      >
        <div
          v-for="(item, idx) in testimonials"
          :key="item.name"
          class="bg-slate-50 border-t-4 border-t-slate-900 p-7 flex flex-col justify-between gap-6"
          :class="[
            layoutMode === 'featured_slider' ? 'min-w-[300px] sm:min-w-[360px] snap-start' : '',
            cardVariantOverrideClass,
            cardFrameClass,
          ]"
          :style="cardSurfaceStyle"
        >
          <div class="space-y-4">
            <div class="flex items-center justify-between gap-2">
              <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-slate-400">
                RECORD #0{{ idx + 1 }}
              </span>
              <RatingStars />
            </div>
            <p class="text-slate-700 text-sm leading-relaxed" :style="subheadingStyle">
              &ldquo;{{ item.quote }}&rdquo;
            </p>
          </div>
          <div class="pt-4 border-t border-slate-300 flex items-center gap-3">
            <span
              class="w-9 h-9 bg-primary-700 text-white text-xs font-bold flex items-center justify-center shrink-0"
            >
              {{ item.initials }}
            </span>
            <div>
              <h4 class="text-xs font-bold uppercase tracking-wider text-slate-950">
                {{ item.name }}
              </h4>
              <p class="text-xs text-slate-500">{{ item.role }}</p>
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
  heading_text: 'Verified Hiring Outcomes',
  subheading_text: 'Feedback from enterprise employers and placed professionals.',
});

const { testimonials } = usePortalHighlights();
</script>
