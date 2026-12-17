<template>
  <section
    v-if="isVisible"
    class="bg-sky-50/40 text-slate-800"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div :class="[sectionHeaderAlignClass(true), 'mb-10']">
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

      <!-- Airy Horizontal Pastel Feature Strips -->
      <div class="max-w-4xl mx-auto space-y-4">
        <div
          v-for="(item, idx) in visiblePillars"
          :key="item.index"
          class="rounded-[2rem] border p-6 md:p-7 flex flex-col sm:flex-row sm:items-center gap-5 transition hover:shadow-md"
          :class="[
            idx % 2 === 0
              ? 'bg-white border-sky-100 hover:border-sky-200'
              : 'bg-rose-50/60 border-rose-100 hover:border-rose-200',
            cardVariantOverrideClass,
            cardFrameClass,
          ]"
          :style="cardSurfaceStyle"
        >
          <div
            class="w-14 h-14 rounded-full bg-white border border-slate-200/80 text-primary-600 font-semibold text-sm flex items-center justify-center shrink-0 shadow-2xs"
          >
            <span v-if="iconLayout === 'numbered'">{{ item.index }}</span>
            <PillarIcon v-else :index="item.index" />
          </div>
          <div class="flex-1 min-w-0">
            <h3 class="text-lg font-semibold text-slate-800 mb-1">{{ item.title }}</h3>
            <p class="text-sm text-slate-500 leading-relaxed" :style="subheadingStyle">
              {{ item.description }}
            </p>
          </div>
          <span
            class="self-start sm:self-center px-3.5 py-1.5 rounded-full bg-white border border-slate-200/80 text-xs font-semibold text-primary-600 shrink-0"
          >
            Step {{ item.index }}
          </span>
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
  sectionHeaderAlignClass,
  cardSurfaceStyle,
  cardFrameClass,
  cardVariantOverrideClass,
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
