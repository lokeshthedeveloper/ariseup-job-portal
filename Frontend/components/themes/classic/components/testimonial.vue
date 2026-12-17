<template>
  <section
    v-if="isVisible"
    class="bg-stone-100 border-b border-stone-200 text-stone-900"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div :class="[sectionHeaderAlignClass(true), 'mb-10']">
        <p class="text-xs italic text-primary-700 mb-2">Testimonials</p>
        <h2
          class="text-3xl md:text-4xl font-serif font-bold text-stone-900 mb-3"
          :style="headingStyle"
        >
          {{ headingText }}
        </h2>
        <div
          class="w-16 border-t border-stone-400 my-3"
          :class="isHeaderCentered(true) ? 'mx-auto' : ''"
        />
        <p class="text-base text-stone-600" :style="subheadingStyle">
          {{ subheadingText }}
        </p>
      </div>

      <!-- Classic Editorial Lead Pull-Quote + Two-Column Footnotes -->
      <div v-if="layoutMode === 'featured_slider'" class="flex overflow-x-auto gap-6 pb-2 snap-x">
        <div
          v-for="item in testimonials"
          :key="item.name"
          class="min-w-[300px] sm:min-w-[360px] snap-start bg-white border border-stone-200 rounded-lg p-7 text-center space-y-4"
          :class="[cardVariantOverrideClass, cardFrameClass]"
          :style="cardSurfaceStyle"
        >
          <RatingStars />
          <p class="text-stone-700 font-serif italic text-sm leading-relaxed">
            &ldquo;{{ item.quote }}&rdquo;
          </p>
          <div class="pt-3 border-t border-stone-200">
            <h4 class="font-bold text-sm text-stone-900">{{ item.name }}</h4>
            <p class="text-xs font-sans text-stone-500">{{ item.role }}</p>
          </div>
        </div>
      </div>

      <div v-else class="max-w-4xl mx-auto bg-white border border-stone-200 rounded-lg shadow-sm">
        <div
          v-if="leadQuote"
          class="p-8 md:p-12 text-center space-y-5 border-b border-stone-200"
          :class="[cardVariantOverrideClass, cardFrameClass]"
          :style="cardSurfaceStyle"
        >
          <div class="flex justify-center"><RatingStars /></div>
          <blockquote
            class="text-xl md:text-2xl font-serif italic text-stone-900 leading-relaxed max-w-2xl mx-auto"
            :style="subheadingStyle"
          >
            &ldquo;{{ leadQuote.quote }}&rdquo;
          </blockquote>
          <div class="pt-2">
            <p class="text-sm font-bold text-stone-900">{{ leadQuote.name }}</p>
            <p class="text-xs font-sans uppercase tracking-wider text-stone-500 mt-0.5">
              {{ leadQuote.role }}
            </p>
          </div>
        </div>

        <div
          v-if="secondaryQuotes.length > 0"
          class="grid grid-cols-1 md:grid-cols-2 divide-y md:divide-y-0 md:divide-x divide-stone-200"
        >
          <div
            v-for="item in secondaryQuotes"
            :key="item.name"
            class="p-7 flex flex-col justify-between gap-4"
            :class="[cardVariantOverrideClass, cardFrameClass]"
            :style="cardSurfaceStyle"
          >
            <p
              class="text-sm font-serif italic text-stone-700 leading-relaxed"
              :style="subheadingStyle"
            >
              &ldquo;{{ item.quote }}&rdquo;
            </p>
            <div class="pt-3 border-t border-stone-100 flex items-center justify-between gap-2">
              <div>
                <h4 class="font-bold text-xs text-stone-900">{{ item.name }}</h4>
                <p class="text-xs text-stone-500">{{ item.role }}</p>
              </div>
              <RatingStars />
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
  isHeaderCentered,
  sectionHeaderAlignClass,
  cardSurfaceStyle,
  cardFrameClass,
  cardVariantOverrideClass,
} = useComponentSettings('testimonial', {
  heading_text: 'Words From Our Community',
  subheading_text: 'Reflections from placed talent and hiring leaders.',
});

const { testimonials } = usePortalHighlights();
const leadQuote = computed(() => testimonials[0] || null);
const secondaryQuotes = computed(() => testimonials.slice(1));
</script>
