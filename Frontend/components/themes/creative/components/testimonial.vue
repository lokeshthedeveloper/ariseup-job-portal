<template>
  <section
    v-if="isVisible"
    class="bg-gradient-to-br from-primary-50/70 via-white to-secondary-50/70 border-b border-primary-100 text-slate-900"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div class="text-center max-w-2xl mx-auto mb-12">
        <span
          class="inline-block px-4 py-1 rounded-full bg-gradient-to-r from-primary-100 to-secondary-100 text-primary-800 text-xs font-extrabold uppercase tracking-wider mb-3"
        >
          Community Voices
        </span>
        <h2 class="text-3xl md:text-4xl font-extrabold text-slate-950 mb-3" :style="headingStyle">
          {{ headingText }}
        </h2>
        <p class="text-base text-slate-600" :style="subheadingStyle">
          {{ subheadingText }}
        </p>
      </div>

      <div :class="layoutGridClass">
        <div
          v-for="item in testimonials"
          :key="item.name"
          class="p-7 flex flex-col justify-between gap-6 relative overflow-hidden"
          :class="[
            getCardVariantClass(cardStyle, 'creative'),
            layoutMode === 'featured_slider' ? 'min-w-[300px] sm:min-w-[360px] snap-start' : '',
          ]"
        >
          <div
            class="h-1 absolute top-0 inset-x-0 bg-gradient-to-r from-primary-500 to-secondary-500"
          />
          <div class="space-y-3 pt-2">
            <RatingStars />
            <p class="text-slate-700 text-sm leading-relaxed" :style="subheadingStyle">
              "{{ item.quote }}"
            </p>
          </div>
          <div class="flex items-center gap-3 pt-4 border-t border-primary-100">
            <div
              class="w-11 h-11 rounded-2xl bg-gradient-to-tr from-primary-600 to-secondary-500 text-white font-extrabold text-sm flex items-center justify-center shrink-0"
            >
              {{ item.initials }}
            </div>
            <div>
              <h4 class="font-extrabold text-sm text-slate-950">{{ item.name }}</h4>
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
  spacing,
} = useComponentSettings('testimonial', {
  heading_text: 'Stories Worth Sharing',
  subheading_text: 'Real journeys from makers and teams hiring on our network.',
});

const { testimonials } = usePortalHighlights();

const layoutGridClass = computed(() => {
  if (layoutMode.value === 'featured_slider') return 'flex overflow-x-auto gap-6 pb-2 snap-x';
  if (layoutMode.value === 'compact' || layoutMode.value === 'list')
    return 'grid grid-cols-1 gap-4';
  return 'grid grid-cols-1 md:grid-cols-3 gap-6';
});
</script>
