<template>
  <section
    v-if="isVisible"
    class="bg-amber-50/40 border-b-4 border-slate-950 text-slate-950"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div class="mb-12">
        <span
          class="inline-block bg-slate-950 text-white px-3 py-1 text-xs font-black uppercase tracking-widest mb-3"
        >
          PROOF
        </span>
        <h2
          class="text-3xl md:text-5xl font-black uppercase tracking-tight text-slate-950 mb-3"
          :style="headingStyle"
        >
          {{ headingText }}
        </h2>
        <p class="text-base font-medium text-slate-700 max-w-2xl" :style="subheadingStyle">
          {{ subheadingText }}
        </p>
      </div>

      <div :class="layoutGridClass">
        <div
          v-for="item in testimonials"
          :key="item.name"
          class="bg-white border-4 border-slate-950 p-7 shadow-[6px_6px_0px_0px_rgba(15,23,42,1)] flex flex-col justify-between gap-6"
          :class="
            layoutMode === 'featured_slider' ? 'min-w-[300px] sm:min-w-[360px] snap-start' : ''
          "
        >
          <div class="space-y-3">
            <RatingStars />
            <p
              class="text-slate-900 font-semibold text-sm leading-relaxed"
              :style="subheadingStyle"
            >
              "{{ item.quote }}"
            </p>
          </div>
          <div class="pt-4 border-t-4 border-slate-950 flex items-center gap-3">
            <div
              class="w-10 h-10 bg-primary-600 text-white font-black text-sm flex items-center justify-center border-2 border-slate-950 shrink-0"
            >
              {{ item.initials }}
            </div>
            <div>
              <h4 class="font-black uppercase text-xs text-slate-950">{{ item.name }}</h4>
              <p class="text-xs font-bold text-slate-600">{{ item.role }}</p>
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
  heading_text: 'Real People. Real Hires.',
  subheading_text: 'Unfiltered feedback from candidates and hiring partners.',
});

const { testimonials } = usePortalHighlights();

const layoutGridClass = computed(() => {
  if (layoutMode.value === 'featured_slider') return 'flex overflow-x-auto gap-6 pb-2 snap-x';
  if (layoutMode.value === 'compact' || layoutMode.value === 'list')
    return 'grid grid-cols-1 gap-4';
  return 'grid grid-cols-1 md:grid-cols-3 gap-6';
});
</script>
