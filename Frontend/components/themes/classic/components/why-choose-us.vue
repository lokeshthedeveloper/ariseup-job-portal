<template>
  <section
    v-if="isVisible"
    class="bg-stone-50 border-b border-stone-200 text-stone-900"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div class="text-center max-w-2xl mx-auto mb-12">
        <p class="text-xs italic text-primary-700 mb-2">Editorial Distinctions</p>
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

      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div
          v-for="item in visiblePillars"
          :key="item.index"
          class="bg-white border border-stone-200 border-l-4 border-l-primary-700 rounded-r-lg p-6 shadow-sm flex items-start gap-5 hover:shadow-md transition"
        >
          <span
            class="w-10 h-10 rounded-md bg-stone-100 border border-stone-200 font-serif italic text-lg font-bold text-primary-700 flex items-center justify-center shrink-0"
          >
            0{{ item.index }}
          </span>
          <div>
            <h3 class="text-lg font-serif font-bold text-stone-900 mb-1.5">{{ item.title }}</h3>
            <p class="text-sm text-stone-600 leading-relaxed font-sans" :style="subheadingStyle">
              {{ item.description }}
            </p>
          </div>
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
