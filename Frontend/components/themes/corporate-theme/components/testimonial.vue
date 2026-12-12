<template>
  <section
    v-if="isVisible"
    class="bg-white border-b border-slate-300 text-slate-900"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div
        class="border-b border-slate-300 pb-6 mb-10 flex flex-col md:flex-row md:items-end justify-between gap-4"
      >
        <div>
          <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-primary-700 mb-2">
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

      <div :class="layoutGridClass">
        <div
          v-for="item in testimonials"
          :key="item.name"
          class="bg-slate-50 border border-slate-300 border-t-4 border-t-slate-900 p-6 rounded-xs flex flex-col justify-between gap-5"
          :class="
            layoutMode === 'featured_slider' ? 'min-w-[300px] sm:min-w-[360px] snap-start' : ''
          "
        >
          <div class="space-y-3">
            <RatingStars />
            <p class="text-slate-700 text-sm leading-relaxed" :style="subheadingStyle">
              "{{ item.quote }}"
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
import { computed } from 'vue';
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
} = useComponentSettings('testimonial', {
  heading_text: 'Verified Hiring Outcomes',
  subheading_text: 'Feedback from enterprise employers and placed professionals.',
});

const { testimonials } = usePortalHighlights();

const layoutGridClass = computed(() => {
  if (layoutMode.value === 'featured_slider') return 'flex overflow-x-auto gap-5 pb-2 snap-x';
  if (layoutMode.value === 'compact' || layoutMode.value === 'list')
    return 'grid grid-cols-1 gap-4';
  return 'grid grid-cols-1 md:grid-cols-3 gap-5';
});
</script>
