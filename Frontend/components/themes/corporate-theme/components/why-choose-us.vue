<template>
  <section
    v-if="isVisible"
    class="bg-slate-100 border-b border-slate-300 text-slate-900"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div
        class="flex flex-col md:flex-row md:items-end justify-between gap-4 border-b border-slate-300 pb-6 mb-10"
      >
        <div>
          <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-primary-700 mb-2">
            Enterprise Standards
          </p>
          <h2 class="text-3xl font-bold text-slate-950" :style="headingStyle">
            {{ headingText }}
          </h2>
        </div>
        <p class="text-sm text-slate-600 max-w-md" :style="subheadingStyle">
          {{ subheadingText }}
        </p>
      </div>

      <div class="grid gap-5" :class="getGridColumnsClass(settings?.columns || '4')">
        <div
          v-for="item in visiblePillars"
          :key="item.index"
          class="bg-white border border-slate-300 border-t-4 border-t-primary-700 p-6 rounded-xs"
          :class="iconLayout === 'left' ? 'flex items-start gap-4' : ''"
        >
          <span
            class="inline-flex w-10 h-10 bg-slate-900 text-white text-xs font-bold uppercase tracking-wider items-center justify-center shrink-0"
            :class="iconLayout === 'left' ? '' : 'mb-4'"
          >
            <span v-if="iconLayout === 'numbered'">{{ item.index }}</span>
            <PillarIcon v-else :index="item.index" />
          </span>
          <div>
            <h3 class="text-base font-bold uppercase tracking-wide text-slate-950 mb-2">
              {{ item.title }}
            </h3>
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
  heading_text: 'Corporate Recruitment Framework',
  subheading_text: 'Consistent evaluation, transparent tracking, and verified company records.',
});

const { pillars } = usePortalHighlights();
const visiblePillars = computed(() => {
  const cols = String(settings.value?.columns || '4');
  return cols === '3' ? pillars.slice(0, 3) : pillars.slice(0, 4);
});
</script>
