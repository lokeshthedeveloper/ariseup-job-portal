<template>
  <section
    v-if="isVisible"
    class="bg-slate-950 text-white border-b-4 border-slate-950"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div class="mb-12">
        <span
          class="inline-block bg-primary-600 text-white px-3 py-1 text-xs font-black uppercase tracking-widest mb-3"
        >
          THE ADVANTAGE
        </span>
        <h2
          class="text-3xl md:text-5xl font-black uppercase tracking-tight text-white mb-3"
          :style="headingStyle"
        >
          {{ headingText }}
        </h2>
        <p class="text-base text-slate-300 max-w-2xl font-medium" :style="subheadingStyle">
          {{ subheadingText }}
        </p>
      </div>

      <div class="grid gap-6" :class="getGridColumnsClass(settings?.columns || '4')">
        <div
          v-for="item in visiblePillars"
          :key="item.index"
          class="bg-slate-900 border-4 border-white p-7 shadow-[6px_6px_0px_0px_rgb(var(--color-primary-600))]"
          :class="iconLayout === 'left' ? 'flex items-start gap-4' : ''"
        >
          <span
            class="inline-flex w-11 h-11 bg-amber-300 text-slate-950 font-black text-base items-center justify-center shrink-0"
            :class="iconLayout === 'left' ? '' : 'mb-5'"
          >
            <span v-if="iconLayout === 'numbered'">{{ item.index }}</span>
            <PillarIcon v-else :index="item.index" />
          </span>
          <div>
            <h3 class="text-lg font-black uppercase tracking-wide text-white mb-2">
              {{ item.title }}
            </h3>
            <p class="text-sm text-slate-300 leading-relaxed" :style="subheadingStyle">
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
  heading_text: 'Why Top Talent Chooses Us',
  subheading_text: 'Zero gatekeeping. Direct company openings and rapid feedback.',
});

const { pillars } = usePortalHighlights();
const visiblePillars = computed(() => {
  const cols = String(settings.value?.columns || '4');
  return cols === '3' ? pillars.slice(0, 3) : pillars.slice(0, 4);
});
</script>
