<template>
  <section
    v-if="isVisible"
    class="bg-stone-100 border-b border-stone-200 text-stone-900"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div class="text-center max-w-2xl mx-auto mb-12">
        <p class="text-xs italic text-primary-700 mb-2">Testimonials</p>
        <h2
          class="text-3xl md:text-4xl font-serif font-bold text-stone-900 mb-3"
          :style="headingStyle"
        >
          {{ headingText }}
        </h2>
        <div class="w-16 border-t border-stone-400 mx-auto my-3" />
        <p class="text-base text-stone-600" :style="subheadingStyle">
          {{ subheadingText }}
        </p>
      </div>

      <div :class="layoutGridClass">
        <div
          v-for="item in testimonials"
          :key="item.name"
          class="bg-white border border-stone-200 rounded-lg p-7 shadow-sm flex flex-col justify-between gap-6 text-center"
          :class="
            layoutMode === 'featured_slider' ? 'min-w-[300px] sm:min-w-[360px] snap-start' : ''
          "
        >
          <div class="space-y-3 flex flex-col items-center">
            <RatingStars />
            <p
              class="text-stone-700 font-serif italic text-sm leading-relaxed"
              :style="subheadingStyle"
            >
              &ldquo;{{ item.quote }}&rdquo;
            </p>
          </div>
          <div class="pt-4 border-t border-stone-200">
            <h4 class="font-bold text-sm text-stone-900">{{ item.name }}</h4>
            <p class="text-xs font-sans text-stone-500 mt-0.5">{{ item.role }}</p>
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
  heading_text: 'Words From Our Community',
  subheading_text: 'Reflections from placed talent and hiring leaders.',
});

const { testimonials } = usePortalHighlights();

const layoutGridClass = computed(() => {
  if (layoutMode.value === 'featured_slider') return 'flex overflow-x-auto gap-6 pb-2 snap-x';
  if (layoutMode.value === 'compact' || layoutMode.value === 'list')
    return 'grid grid-cols-1 gap-4';
  return 'grid grid-cols-1 md:grid-cols-3 gap-6';
});
</script>
