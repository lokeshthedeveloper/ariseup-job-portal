<template>
  <section
    v-if="isVisible"
    class="bg-stone-50 border-b border-stone-300 text-stone-900 font-serif"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div class="text-center max-w-2xl mx-auto mb-12">
        <p class="text-xs italic text-primary-700 mb-2">Editorial Distinctions</p>
        <h2 class="text-3xl md:text-4xl font-bold text-stone-900 mb-3" :style="headingStyle">
          {{ headingText }}
        </h2>
        <div class="w-16 border-t border-stone-400 mx-auto my-3" />
        <p class="text-base text-stone-600" :style="subheadingStyle">
          {{ subheadingText }}
        </p>
      </div>

      <div class="grid gap-8" :class="getGridColumnsClass(settings?.columns || '4')">
        <div
          v-for="item in visiblePillars"
          :key="item.index"
          class="bg-white border border-stone-300 rounded-md p-7"
          :class="iconLayout === 'left' ? 'flex items-start gap-4' : ''"
        >
          <span
            class="inline-flex w-10 h-10 rounded-md bg-stone-100 text-primary-700 items-center justify-center shrink-0"
            :class="iconLayout === 'left' ? '' : 'mb-3'"
          >
            <span v-if="iconLayout === 'numbered'" class="font-serif italic text-xl font-bold"
              >{{ item.index }}.</span
            >
            <PillarIcon v-else :index="item.index" />
          </span>
          <div>
            <h3 class="text-lg font-bold text-stone-900 mb-2">{{ item.title }}</h3>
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
import PillarIcon from '~/components/website/shared/PillarIcon.vue';
import { getGridColumnsClass, getSectionSpacingClass } from '~/utils/themeTokens';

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
  iconLayout,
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
