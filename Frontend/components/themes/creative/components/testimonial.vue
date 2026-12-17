<template>
  <section
    v-if="isVisible"
    class="bg-gradient-to-br from-primary-50/70 via-white to-secondary-50/70 border-b border-primary-100 text-slate-900"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div :class="[sectionHeaderAlignClass(true), 'mb-12']">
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

      <!-- Staggered Wave Bento Testimonials -->
      <div :class="layoutGridClass">
        <div
          v-for="(item, idx) in testimonials"
          :key="item.name"
          class="p-7 flex flex-col justify-between gap-6 relative overflow-hidden transition hover:-translate-y-1"
          :class="[
            cardStyle && cardStyle !== 'auto'
              ? getCardVariantClass(cardStyle, 'creative')
              : 'rounded-[2rem] bg-white border-2 border-primary-100 shadow-lg',
            layoutMode === 'grid' && idx === 1 ? 'md:translate-y-4 border-secondary-200' : '',
            layoutMode === 'featured_slider' ? 'min-w-[300px] sm:min-w-[360px] snap-start' : '',
            authorLayout === 'side' ? 'sm:flex-row sm:items-start' : '',
            cardVariantOverrideClass,
            cardFrameClass,
          ]"
          :style="cardSurfaceStyle"
        >
          <div
            class="h-1.5 absolute top-0 inset-x-0 bg-gradient-to-r"
            :class="
              idx === 1 ? 'from-secondary-500 to-primary-500' : 'from-primary-500 to-secondary-500'
            "
          />
          <div v-if="authorLayout !== 'bottom'" class="flex items-center gap-3 pt-1 shrink-0">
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

          <p class="text-slate-700 text-sm leading-relaxed" :style="subheadingStyle">
            &ldquo;{{ item.quote }}&rdquo;
          </p>

          <div
            v-if="authorLayout === 'bottom'"
            class="flex items-center justify-between gap-3 pt-3 border-t border-primary-100"
          >
            <div class="flex items-center gap-2.5">
              <div
                class="w-9 h-9 rounded-xl bg-gradient-to-tr from-primary-600 to-secondary-500 text-white font-extrabold text-xs flex items-center justify-center shrink-0"
              >
                {{ item.initials }}
              </div>
              <div>
                <h4 class="font-extrabold text-xs text-slate-950">{{ item.name }}</h4>
                <p class="text-[11px] text-slate-500">{{ item.role }}</p>
              </div>
            </div>
            <RatingStars />
          </div>

          <div
            v-else
            class="flex items-center justify-between pt-3 border-t border-primary-100 shrink-0"
          >
            <RatingStars />
            <span
              class="text-[11px] font-extrabold uppercase tracking-wider text-primary-700 bg-primary-50 px-2.5 py-0.5 rounded-full"
            >
              Verified
            </span>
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
  heading_text: 'Stories Worth Sharing',
  subheading_text: 'Real journeys from makers and teams hiring on our network.',
});

const { testimonials } = usePortalHighlights();

const layoutGridClass = computed(() => {
  if (layoutMode.value === 'featured_slider') return 'flex overflow-x-auto gap-6 pb-2 snap-x';
  if (layoutMode.value === 'compact' || layoutMode.value === 'list')
    return 'grid grid-cols-1 gap-4';
  return 'grid grid-cols-1 md:grid-cols-3 gap-6 md:pb-4';
});
</script>
