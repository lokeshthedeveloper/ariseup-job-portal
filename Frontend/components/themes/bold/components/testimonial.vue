<template>
  <section
    v-if="isVisible"
    class="bg-amber-50/40 border-b-4 border-slate-950 text-slate-950"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div :class="[sectionHeaderAlignClass(false), 'mb-10']">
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

      <!-- Asymmetric Brutalist Pull-Quote Wall -->
      <div
        v-if="layoutMode === 'featured_slider' || layoutMode === 'compact' || layoutMode === 'list'"
        :class="
          layoutMode === 'featured_slider'
            ? 'flex overflow-x-auto gap-6 pb-2 snap-x'
            : 'grid grid-cols-1 gap-5'
        "
      >
        <div
          v-for="item in testimonials"
          :key="item.name"
          class="bg-white border-4 border-slate-950 p-7 shadow-[6px_6px_0px_0px_rgba(15,23,42,1)] flex flex-col justify-between gap-5"
          :class="[
            layoutMode === 'featured_slider' ? 'min-w-[300px] sm:min-w-[360px] snap-start' : '',
            cardVariantOverrideClass,
            cardFrameClass,
          ]"
          :style="cardSurfaceStyle"
        >
          <RatingStars />
          <p class="text-slate-900 font-semibold text-sm leading-relaxed" :style="subheadingStyle">
            &ldquo;{{ item.quote }}&rdquo;
          </p>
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

      <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div
          v-if="leadQuote"
          class="md:col-span-2 bg-amber-300 border-4 border-slate-950 p-8 md:p-10 shadow-[8px_8px_0px_0px_rgba(15,23,42,1)] flex flex-col md:flex-row md:items-center justify-between gap-6"
          :class="[cardVariantOverrideClass, cardFrameClass]"
          :style="cardSurfaceStyle"
        >
          <div class="space-y-4 max-w-3xl">
            <div class="flex items-center gap-3">
              <span
                class="bg-slate-950 text-amber-300 px-2.5 py-1 text-[11px] font-black uppercase tracking-widest"
              >
                FEATURED VOICE
              </span>
              <RatingStars />
            </div>
            <p
              class="text-xl md:text-2xl font-black text-slate-950 leading-snug"
              :style="subheadingStyle"
            >
              &ldquo;{{ leadQuote.quote }}&rdquo;
            </p>
          </div>
          <div
            class="flex items-center gap-3 shrink-0 bg-white border-4 border-slate-950 px-4 py-3"
          >
            <div
              class="w-10 h-10 bg-primary-600 text-white font-black text-sm flex items-center justify-center border-2 border-slate-950 shrink-0"
            >
              {{ leadQuote.initials }}
            </div>
            <div>
              <h4 class="font-black uppercase text-xs text-slate-950">{{ leadQuote.name }}</h4>
              <p class="text-xs font-bold text-slate-600">{{ leadQuote.role }}</p>
            </div>
          </div>
        </div>

        <div
          v-for="item in secondaryQuotes"
          :key="item.name"
          class="bg-white border-4 border-slate-950 p-7 shadow-[6px_6px_0px_0px_rgba(15,23,42,1)] flex flex-col justify-between gap-5"
          :class="[cardVariantOverrideClass, cardFrameClass]"
          :style="cardSurfaceStyle"
        >
          <div class="space-y-3">
            <RatingStars />
            <p class="text-slate-900 font-bold text-sm leading-relaxed" :style="subheadingStyle">
              &ldquo;{{ item.quote }}&rdquo;
            </p>
          </div>
          <div class="pt-4 border-t-4 border-slate-950 flex items-center gap-3">
            <div
              class="w-10 h-10 bg-slate-950 text-amber-300 font-black text-sm flex items-center justify-center shrink-0"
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
  sectionHeaderAlignClass,
  cardSurfaceStyle,
  cardFrameClass,
  cardVariantOverrideClass,
} = useComponentSettings('testimonial', {
  heading_text: 'Real People. Real Hires.',
  subheading_text: 'Unfiltered feedback from candidates and hiring partners.',
});

const { testimonials } = usePortalHighlights();
const leadQuote = computed(() => testimonials[0] || null);
const secondaryQuotes = computed(() => testimonials.slice(1));
</script>
