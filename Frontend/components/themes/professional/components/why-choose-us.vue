<template>
  <section
    v-if="isVisible"
    class="bg-white border-b border-slate-200 text-slate-900"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="[containerClass]">
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <div
          class="lg:col-span-4 bg-slate-900 text-white rounded-lg p-8 border-t-4 border-t-primary-500 shadow-lg space-y-4"
          :class="isHeaderCentered(false) ? 'text-center' : 'text-left'"
        >
          <p class="text-xs font-bold uppercase tracking-[0.18em] text-primary-300">
            Executive Advantage
          </p>
          <h2 class="text-3xl font-bold text-white" :style="headingStyle">
            {{ headingText }}
          </h2>
          <p class="text-sm text-slate-300 leading-relaxed" :style="subheadingStyle">
            {{ subheadingText }}
          </p>
        </div>

        <div class="lg:col-span-8 space-y-4">
          <div
            v-for="item in visiblePillars"
            :key="item.index"
            class="bg-white border border-slate-200 border-l-4 border-l-primary-600 rounded-lg p-6 shadow-xs hover:shadow-md transition flex items-start gap-4"
            :class="[cardVariantOverrideClass, cardFrameClass]"
            :style="cardSurfaceStyle"
          >
            <span
              class="w-10 h-10 rounded-lg bg-slate-900 text-white text-xs font-bold flex items-center justify-center shrink-0"
            >
              <span v-if="iconLayout === 'numbered'">{{ item.index }}</span>
              <PillarIcon v-else :index="item.index" />
            </span>
            <div>
              <h3 class="text-base font-bold text-slate-900 mb-1">{{ item.title }}</h3>
              <p class="text-sm text-slate-600 leading-relaxed" :style="subheadingStyle">
                {{ item.description }}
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
import PillarIcon from '~/components/website/shared/PillarIcon.vue';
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
  iconLayout,
  spacing,
  isHeaderCentered,
  cardSurfaceStyle,
  cardFrameClass,
  cardVariantOverrideClass,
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
