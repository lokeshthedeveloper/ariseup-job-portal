<template>
  <section
    v-if="isVisible"
    class="bg-white border-b border-slate-200 text-slate-900"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div class="mb-12 max-w-2xl">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-secondary-700 mb-2">
          Executive Advantage
        </p>
        <h2 class="text-3xl md:text-4xl font-bold text-slate-900 mb-3" :style="headingStyle">
          {{ headingText }}
        </h2>
        <p class="text-base text-slate-600" :style="subheadingStyle">
          {{ subheadingText }}
        </p>
      </div>

      <div class="grid gap-6" :class="getGridColumnsClass(settings?.columns || '4')">
        <div
          v-for="item in visiblePillars"
          :key="item.index"
          class="bg-white border border-slate-200 border-l-4 border-l-primary-600 rounded-lg p-7 shadow-xs hover:shadow-md transition"
          :class="iconLayout === 'left' ? 'flex items-start gap-4' : ''"
        >
          <span
            class="w-10 h-10 rounded-lg bg-slate-900 text-white text-xs font-bold flex items-center justify-center shrink-0"
            :class="iconLayout === 'left' ? '' : 'mb-4'"
          >
            <span v-if="iconLayout === 'numbered'">{{ item.index }}</span>
            <PillarIcon v-else :index="item.index" />
          </span>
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
  heading_text: 'Precision Talent Acquisition',
  subheading_text: 'Designed for accountability, compliance, and speed from shortlist to hire.',
});

const { pillars } = usePortalHighlights();
const visiblePillars = computed(() => {
  const cols = String(settings.value?.columns || '4');
  return cols === '3' ? pillars.slice(0, 3) : pillars.slice(0, 4);
});
</script>
