<template>
  <section
    v-if="isVisible"
    class="bg-slate-950 border-b border-slate-800 text-slate-100"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div class="max-w-2xl mb-12">
        <span class="text-xs font-bold uppercase tracking-widest text-primary-400">
          Platform Advantage
        </span>
        <h2 class="text-3xl md:text-4xl font-bold text-white mt-2 mb-3" :style="headingStyle">
          {{ headingText }}
        </h2>
        <p class="text-base text-slate-400" :style="subheadingStyle">
          {{ subheadingText }}
        </p>
      </div>

      <div class="grid gap-6" :class="getGridColumnsClass(settings?.columns || '4')">
        <div
          v-for="item in visiblePillars"
          :key="item.index"
          class="p-7 hover:border-primary-500/60 transition"
          :class="[
            getCardVariantClass(cardStyle, 'dark-theme'),
            iconLayout === 'left' ? 'flex items-start gap-4' : '',
          ]"
        >
          <div
            class="flex items-center justify-between mb-4"
            :class="iconLayout === 'left' ? 'shrink-0 mb-0' : ''"
          >
            <span
              class="w-11 h-11 rounded-xl bg-primary-500/15 border border-primary-500/30 text-primary-300 font-mono text-sm font-bold flex items-center justify-center"
            >
              <span v-if="iconLayout === 'numbered'">{{ item.index }}</span>
              <PillarIcon v-else :index="item.index" />
            </span>
          </div>
          <div>
            <h3 class="text-lg font-bold text-white mb-2">{{ item.title }}</h3>
            <p class="text-sm text-slate-400 leading-relaxed" :style="subheadingStyle">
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
  heading_text: 'Engineered for Modern Hiring',
  subheading_text: 'Clear workflows built for serious candidates and fast-moving teams.',
});

const { pillars } = usePortalHighlights();
const visiblePillars = computed(() => {
  const cols = String(settings.value?.columns || '4');
  return cols === '3' ? pillars.slice(0, 3) : pillars.slice(0, 4);
});
</script>
