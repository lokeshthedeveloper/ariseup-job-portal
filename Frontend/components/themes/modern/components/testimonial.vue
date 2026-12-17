<template>
  <section
    v-if="isVisible"
    class="bg-zinc-50 border-b border-zinc-200/80 text-zinc-900"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="[containerClass]">
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
        <div
          class="lg:col-span-4 lg:sticky lg:top-24 space-y-3"
          :class="isHeaderCentered(false) ? 'text-center' : 'text-left'"
        >
          <span
            class="inline-flex px-3 py-1 rounded-full bg-primary-50 text-primary-600 text-xs font-bold"
          >
            Social Proof
          </span>
          <h2
            class="text-3xl md:text-4xl font-extrabold tracking-tight text-zinc-950"
            :style="headingStyle"
          >
            {{ headingText }}
          </h2>
          <p class="text-base text-zinc-500 leading-relaxed" :style="subheadingStyle">
            {{ subheadingText }}
          </p>
        </div>

        <!-- Minimalist Zinc Stacked Hairline Endorsements -->
        <div
          class="lg:col-span-8"
          :class="
            layoutMode === 'featured_slider'
              ? 'flex overflow-x-auto gap-5 pb-2 snap-x'
              : 'rounded-2xl border border-zinc-200 bg-white divide-y divide-zinc-200 overflow-hidden'
          "
        >
          <div
            v-for="item in testimonials"
            :key="item.name"
            class="p-6 md:p-7 space-y-4"
            :class="[
              layoutMode === 'featured_slider'
                ? 'min-w-[300px] sm:min-w-[360px] snap-start rounded-2xl border border-zinc-200 bg-white'
                : '',
              cardVariantOverrideClass,
              cardFrameClass,
            ]"
            :style="cardSurfaceStyle"
          >
            <div class="flex items-center justify-between gap-3">
              <div class="flex items-center gap-3">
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
              <RatingStars />
            </div>
            <p class="text-zinc-600 text-sm leading-relaxed" :style="subheadingStyle">
              &ldquo;{{ item.quote }}&rdquo;
            </p>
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
  heading_text: 'Loved by Modern Teams',
  subheading_text: 'Why candidates and recruiters move faster with our workflow.',
});

const { testimonials } = usePortalHighlights();
</script>
