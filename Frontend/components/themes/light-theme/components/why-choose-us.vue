<template>
  <section
    v-if="isVisible"
    class="bg-sky-50/40 text-slate-800"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div class="text-center max-w-2xl mx-auto mb-12">
        <span
          class="inline-block px-4 py-1 rounded-full bg-white border border-slate-200 text-xs font-medium text-primary-600 mb-3"
        >
          Why Teams Love It
        </span>
        <h2 class="text-3xl md:text-4xl font-semibold text-slate-800 mb-3" :style="headingStyle">
          {{ headingText }}
        </h2>
        <p class="text-base text-slate-500" :style="subheadingStyle">
          {{ subheadingText }}
        </p>
      </div>

      <div class="grid gap-6" :class="getGridColumnsClass(settings?.columns || '4')">
        <div
          v-for="item in visiblePillars"
          :key="item.index"
          class="p-8 transition duration-200 hover:-translate-y-0.5 hover:shadow-md"
          :class="[
            getCardVariantClass(cardStyle, 'light-theme'),
            iconLayout === 'left' ? 'flex items-start gap-4 text-left' : 'text-center',
          ]"
        >
          <div
            class="w-12 h-12 rounded-full bg-primary-50 text-primary-600 font-semibold text-sm flex items-center justify-center shrink-0"
            :class="iconLayout === 'left' ? '' : 'mx-auto mb-5'"
          >
            <span v-if="iconLayout === 'numbered'">{{ item.index }}</span>
            <PillarIcon v-else :index="item.index" />
          </div>
          <div>
            <h3 class="text-lg font-semibold text-slate-800 mb-2">{{ item.title }}</h3>
            <p class="text-sm text-slate-500 leading-relaxed" :style="subheadingStyle">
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
} = useComponentSettings('why-choose-us', {
  heading_text: 'Designed Around Clarity',
  subheading_text: 'Everything candidates and hiring teams need without visual clutter.',
});

const { pillars } = usePortalHighlights();
const visiblePillars = computed(() => {
  const cols = String(settings.value?.columns || '4');
  return cols === '3' ? pillars.slice(0, 3) : pillars.slice(0, 4);
});
</script>
