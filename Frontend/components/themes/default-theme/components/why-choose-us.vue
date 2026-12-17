<template>
  <section
    v-if="isVisible"
    class="bg-white border-b border-slate-200 text-slate-900"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div :class="[sectionHeaderAlignClass(true), 'mb-12']">
        <h2 class="text-3xl md:text-4xl font-bold text-slate-900 mb-3" :style="headingStyle">
          {{ headingText }}
        </h2>
        <p class="text-base md:text-lg text-slate-600" :style="subheadingStyle">
          {{ subheadingText }}
        </p>
      </div>

      <div
        class="grid gap-6"
        :class="
          visiblePillars.length === 3
            ? 'grid-cols-1 md:grid-cols-3'
            : getGridColumnsClass(settings?.columns || '4')
        "
      >
        <div
          v-for="item in visiblePillars"
          :key="item.index"
          class="p-7 transition duration-200 hover:border-primary-300 hover:shadow-md"
          :class="[
            getCardVariantClass(cardStyle, 'default-theme'),
            iconLayout === 'left' ? 'flex items-start gap-4' : '',
            cardVariantOverrideClass,
            cardFrameClass,
          ]"
          :style="cardSurfaceStyle"
        >
          <div
            class="w-12 h-12 rounded-xl bg-primary-50 text-primary-600 font-bold flex items-center justify-center shrink-0"
            :class="iconLayout === 'left' ? '' : 'mb-5'"
          >
            <span v-if="iconLayout === 'numbered'">{{ item.index }}</span>
            <PillarIcon v-else :index="item.index" />
          </div>
          <div>
            <h3 class="text-lg font-bold text-slate-900 mb-2">{{ item.title }}</h3>
            <p class="text-sm text-slate-600 leading-relaxed" :style="subheadingStyle">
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
import {
  getCardVariantClass,
  getGridColumnsClass,
  getSectionSpacingClass,
} from '~/utils/themeTokens';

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
  cardStyle,
  spacing,
  sectionHeaderAlignClass,
  cardSurfaceStyle,
  cardFrameClass,
  cardVariantOverrideClass,
} = useComponentSettings('why-choose-us', {
  heading_text: 'Why Choose Us?',
  subheading_text: 'We provide a simplified, transparent, and direct job searching experience.',
});

const { pillars } = usePortalHighlights();
const visiblePillars = computed(() => {
  const cols = String(settings.value?.columns || '4');
  return cols === '3' ? pillars.slice(0, 3) : pillars.slice(0, 4);
});
</script>
