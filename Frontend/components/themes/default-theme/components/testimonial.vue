<template>
  <section
    v-if="isVisible"
    class="bg-slate-50 border-b border-slate-200 text-slate-900"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div :class="[sectionHeaderAlignClass(true), 'mb-12']">
        <h2 class="text-3xl md:text-4xl font-bold text-slate-900 mb-3" :style="headingStyle">
          {{ headingText }}
        </h2>
        <p class="text-base md:text-lg text-slate-600" :style="subheadingStyle">
          {{ subheadingText }}
        </p>
      </div>

      <div :class="layoutGridClass">
        <div
          v-for="item in testimonials"
          :key="item.name"
          class="p-7 flex flex-col justify-between gap-6"
          :class="[
            getCardVariantClass(cardStyle, 'default-theme'),
            layoutMode === 'featured_slider' ? 'min-w-[300px] sm:min-w-[360px] snap-start' : '',
            authorLayout === 'side' ? 'sm:flex-row sm:items-start' : '',
            cardVariantOverrideClass,
            cardFrameClass,
          ]"
          :style="cardSurfaceStyle"
        >
          <div
            v-if="authorLayout === 'top_badge'"
            class="flex items-center gap-3 pb-3 border-b border-slate-100"
          >
            <div
              class="w-10 h-10 rounded-full bg-primary-100 text-primary-700 font-bold text-sm flex items-center justify-center shrink-0"
            >
              {{ item.initials }}
            </div>
            <div>
              <h4 class="font-bold text-sm text-slate-900">{{ item.name }}</h4>
              <p class="text-xs text-slate-500">{{ item.role }}</p>
            </div>
          </div>

          <div class="space-y-3">
            <RatingStars />
            <p class="text-slate-600 text-sm leading-relaxed" :style="subheadingStyle">
              "{{ item.quote }}"
            </p>
          </div>

          <div
            v-if="authorLayout !== 'top_badge'"
            class="flex items-center gap-3 pt-4 border-t border-slate-100 shrink-0"
          >
            <div
              class="w-10 h-10 rounded-full bg-primary-100 text-primary-700 font-bold text-sm flex items-center justify-center shrink-0"
            >
              {{ item.initials }}
            </div>
            <div>
              <h4 class="font-bold text-sm text-slate-900">{{ item.name }}</h4>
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
import { getCardVariantClass, getSectionSpacingClass } from '~/utils/themeTokens';

const {
  isVisible,
  headingText,
  subheadingText,
  containerStyle,
  containerClass,
  sectionFrameClass,
  headingStyle,
  subheadingStyle,
  cardStyle,
  layoutMode,
  authorLayout,
  spacing,
  sectionHeaderAlignClass,
  cardSurfaceStyle,
  cardFrameClass,
  cardVariantOverrideClass,
} = useComponentSettings('testimonial', {
  heading_text: 'What Our Users Say',
  subheading_text: 'Real experiences from candidates and hiring managers across the portal.',
});

const { testimonials } = usePortalHighlights();

const layoutGridClass = computed(() => {
  if (layoutMode.value === 'featured_slider') return 'flex overflow-x-auto gap-6 pb-2 snap-x';
  if (layoutMode.value === 'compact' || layoutMode.value === 'list')
    return 'grid grid-cols-1 gap-4';
  return 'grid grid-cols-1 md:grid-cols-3 gap-6';
});
</script>
