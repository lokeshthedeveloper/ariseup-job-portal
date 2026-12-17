<template>
  <section
    v-if="isVisible"
    class="bg-stone-50 border-b border-stone-200 text-stone-900"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div :class="[sectionHeaderAlignClass(true), 'mb-10']">
        <p class="text-xs italic text-primary-700 mb-2">Editorial Distinctions</p>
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

      <!-- Unboxed Heritage Broadsheet Manifesto Columns -->
      <div class="max-w-4xl mx-auto bg-white border-y-2 border-stone-300 divide-y divide-stone-200">
        <div
          v-for="item in visiblePillars"
          :key="item.index"
          class="py-6 px-6 md:px-10 grid grid-cols-1 md:grid-cols-12 gap-4 items-baseline"
          :class="[cardVariantOverrideClass, cardFrameClass]"
          :style="cardSurfaceStyle"
        >
          <div class="md:col-span-5 flex items-baseline gap-4">
            <span class="font-serif italic text-2xl font-bold text-primary-700 shrink-0">
              0{{ item.index }}.
            </span>
            <h3 class="text-lg font-serif font-bold text-stone-900">{{ item.title }}</h3>
          </div>
          <p
            class="md:col-span-7 text-sm text-stone-600 leading-relaxed font-sans"
            :style="subheadingStyle"
          >
            {{ item.description }}
          </p>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { getSectionSpacingClass } from '~/utils/themeTokens';

const {
  settings,
  isVisible,
  headingText,
  subheadingText,
  containerStyle,
  containerClass,
  sectionFrameClass,
  headingStyle,
  subheadingStyle,
  spacing,
  isHeaderCentered,
  sectionHeaderAlignClass,
  cardSurfaceStyle,
  cardFrameClass,
  cardVariantOverrideClass,
} = useComponentSettings('why-choose-us', {
  heading_text: 'Our Guiding Principles',
  subheading_text: 'Thoughtful matching anchored in transparency and mutual respect.',
});

const { pillars } = usePortalHighlights();
const visiblePillars = computed(() => {
  const cols = String(settings.value?.columns || '4');
  return cols === '3' ? pillars.slice(0, 3) : pillars.slice(0, 4);
});
</script>
