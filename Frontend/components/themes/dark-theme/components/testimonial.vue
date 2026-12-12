<template>
  <section
    v-if="isVisible"
    class="bg-slate-900 border-b border-slate-800 text-slate-100"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div class="max-w-2xl mb-12">
        <span class="text-xs font-bold uppercase tracking-widest text-primary-400">
          Verified Voices
        </span>
        <h2 class="text-3xl md:text-4xl font-bold text-white mt-2 mb-3" :style="headingStyle">
          {{ headingText }}
        </h2>
        <p class="text-base text-slate-400" :style="subheadingStyle">
          {{ subheadingText }}
        </p>
      </div>

      <div :class="layoutGridClass">
        <div
          v-for="item in testimonials"
          :key="item.name"
          class="p-7 flex flex-col justify-between gap-6"
          :class="[
            getCardVariantClass(cardStyle, 'dark-theme'),
            layoutMode === 'featured_slider' ? 'min-w-[300px] sm:min-w-[360px] snap-start' : '',
          ]"
        >
          <div class="space-y-3">
            <div class="flex items-center justify-between gap-2">
              <span class="text-3xl font-black text-primary-500/70 leading-none">&ldquo;</span>
              <RatingStars />
            </div>
            <p class="text-slate-300 text-sm leading-relaxed" :style="subheadingStyle">
              {{ item.quote }}
            </p>
          </div>
          <div
            class="flex items-center gap-3 pt-4 border-t border-slate-800"
            :class="authorLayout === 'top_badge' ? '-order-1 border-t-0 border-b pb-4 pt-0' : ''"
          >
            <div
              class="w-10 h-10 rounded-xl bg-primary-500/20 border border-primary-500/30 text-primary-300 font-bold text-sm flex items-center justify-center shrink-0"
            >
              {{ item.initials }}
            </div>
            <div>
              <h4 class="font-bold text-sm text-white">{{ item.name }}</h4>
              <p class="text-xs text-slate-400">{{ item.role }}</p>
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
} = useComponentSettings('testimonial', {
  heading_text: 'Trusted by Builders & Recruiters',
  subheading_text: 'Feedback from teams and specialists hired through the platform.',
});

const { testimonials } = usePortalHighlights();

const layoutGridClass = computed(() => {
  if (layoutMode.value === 'featured_slider') return 'flex overflow-x-auto gap-6 pb-2 snap-x';
  if (layoutMode.value === 'compact' || layoutMode.value === 'list')
    return 'grid grid-cols-1 gap-4';
  return 'grid grid-cols-1 md:grid-cols-3 gap-6';
});
</script>
