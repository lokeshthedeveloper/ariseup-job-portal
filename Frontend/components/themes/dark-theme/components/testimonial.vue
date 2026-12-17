<template>
  <section
    v-if="isVisible"
    class="bg-slate-900 border-b border-slate-800 text-slate-100"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div :class="[sectionHeaderAlignClass(false), 'mb-10']">
        <span class="text-xs font-mono uppercase tracking-widest text-primary-400">
          Verified Voices
        </span>
        <h2 class="text-3xl md:text-4xl font-bold text-white mt-2 mb-3" :style="headingStyle">
          {{ headingText }}
        </h2>
        <p class="text-base text-slate-400" :style="subheadingStyle">
          {{ subheadingText }}
        </p>
      </div>

      <div
        v-if="layoutMode === 'featured_slider' || layoutMode === 'compact' || layoutMode === 'list'"
        :class="
          layoutMode === 'featured_slider'
            ? 'flex overflow-x-auto gap-6 pb-2 snap-x'
            : 'grid grid-cols-1 gap-4'
        "
      >
        <div
          v-for="item in testimonials"
          :key="item.name"
          class="p-7 rounded-2xl bg-slate-950/90 border border-slate-800 flex flex-col justify-between gap-5"
          :class="[
            layoutMode === 'featured_slider' ? 'min-w-[300px] sm:min-w-[360px] snap-start' : '',
            cardVariantOverrideClass,
            cardFrameClass,
          ]"
          :style="cardSurfaceStyle"
        >
          <RatingStars />
          <p class="text-slate-300 text-sm leading-relaxed" :style="subheadingStyle">
            "{{ item.quote }}"
          </p>
          <div class="flex items-center gap-3 pt-4 border-t border-slate-800">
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

      <!-- Asymmetric 6/6 Hero Spotlight + Stacked Console Quotes -->
      <div v-else class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
        <div
          v-if="leadQuote"
          class="lg:col-span-6 rounded-2xl bg-gradient-to-br from-slate-950 via-slate-950 to-primary-950/50 border border-slate-800 p-8 md:p-10 flex flex-col justify-between gap-8"
          :class="[cardVariantOverrideClass, cardFrameClass]"
          :style="cardSurfaceStyle"
        >
          <div class="space-y-4">
            <div class="flex items-center justify-between gap-2">
              <span
                class="text-[11px] font-mono uppercase tracking-widest px-3 py-1 rounded-full bg-primary-500/15 border border-primary-500/30 text-primary-300"
              >
                Featured Endorsement
              </span>
              <RatingStars />
            </div>
            <p
              class="text-lg md:text-xl font-semibold text-white leading-relaxed"
              :style="subheadingStyle"
            >
              &ldquo;{{ leadQuote.quote }}&rdquo;
            </p>
          </div>
          <div class="flex items-center gap-3.5 pt-5 border-t border-slate-800">
            <div
              class="w-12 h-12 rounded-xl bg-primary-600 text-white font-bold text-sm flex items-center justify-center shrink-0"
            >
              {{ leadQuote.initials }}
            </div>
            <div>
              <h4 class="font-bold text-base text-white">{{ leadQuote.name }}</h4>
              <p class="text-xs text-slate-400">{{ leadQuote.role }}</p>
            </div>
          </div>
        </div>

        <div class="lg:col-span-6 flex flex-col justify-between gap-4">
          <div
            v-for="item in secondaryQuotes"
            :key="item.name"
            class="flex-1 rounded-2xl bg-slate-950/80 border border-slate-800 p-6 flex flex-col sm:flex-row sm:items-start gap-4"
            :class="[cardVariantOverrideClass, cardFrameClass]"
            :style="cardSurfaceStyle"
          >
            <div
              class="w-11 h-11 rounded-xl bg-primary-500/15 border border-primary-500/30 text-primary-300 font-bold text-sm flex items-center justify-center shrink-0"
            >
              {{ item.initials }}
            </div>
            <div class="space-y-2.5 flex-1">
              <div class="flex items-center justify-between gap-2 flex-wrap">
                <div>
                  <h4 class="font-bold text-sm text-white">{{ item.name }}</h4>
                  <p class="text-xs text-slate-400">{{ item.role }}</p>
                </div>
                <RatingStars />
              </div>
              <p class="text-sm text-slate-300 leading-relaxed" :style="subheadingStyle">
                &ldquo;{{ item.quote }}&rdquo;
              </p>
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
  heading_text: 'Trusted by Builders & Recruiters',
  subheading_text: 'Feedback from teams and specialists hired through the platform.',
});

const { testimonials } = usePortalHighlights();
const leadQuote = computed(() => testimonials[0] || null);
const secondaryQuotes = computed(() => testimonials.slice(1));
</script>
