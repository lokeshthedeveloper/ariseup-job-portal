<template>
  <section
    v-if="isVisible"
    class="bg-zinc-50 border-b border-zinc-200/80 text-zinc-900"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div class="max-w-2xl mb-12">
        <span
          class="inline-flex px-3 py-1 rounded-full bg-primary-50 text-primary-600 text-xs font-bold mb-3"
        >
          Social Proof
        </span>
        <h2
          class="text-3xl md:text-4xl font-extrabold tracking-tight text-zinc-950 mb-3"
          :style="headingStyle"
        >
          {{ headingText }}
        </h2>
        <p class="text-base text-zinc-500" :style="subheadingStyle">
          {{ subheadingText }}
        </p>
      </div>

      <div :class="layoutGridClass">
        <div
          v-for="item in testimonials"
          :key="item.name"
          class="p-6 flex flex-col justify-between gap-6"
          :class="[
            getCardVariantClass(cardStyle, 'modern'),
            layoutMode === 'featured_slider' ? 'min-w-[300px] sm:min-w-[360px] snap-start' : '',
          ]"
        >
          <div class="space-y-3">
            <RatingStars />
            <p class="text-zinc-600 text-sm leading-relaxed" :style="subheadingStyle">
              "{{ item.quote }}"
            </p>
          </div>
          <div class="flex items-center gap-3 pt-4 border-t border-zinc-100">
            <div
              class="w-9 h-9 rounded-full bg-zinc-900 text-white font-bold text-xs flex items-center justify-center shrink-0"
            >
              {{ item.initials }}
            </div>
            <div>
              <h4 class="font-bold text-sm text-zinc-950">{{ item.name }}</h4>
              <p class="text-xs text-zinc-500">{{ item.role }}</p>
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
  spacing,
} = useComponentSettings('testimonial', {
  heading_text: 'Loved by Modern Teams',
  subheading_text: 'Why candidates and recruiters move faster with our workflow.',
});

const { testimonials } = usePortalHighlights();

const layoutGridClass = computed(() => {
  if (layoutMode.value === 'featured_slider') return 'flex overflow-x-auto gap-5 pb-2 snap-x';
  if (layoutMode.value === 'compact' || layoutMode.value === 'list')
    return 'grid grid-cols-1 gap-4';
  return 'grid grid-cols-1 md:grid-cols-3 gap-5';
});
</script>
