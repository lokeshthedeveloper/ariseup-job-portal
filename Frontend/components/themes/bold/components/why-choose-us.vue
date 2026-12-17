<template>
  <section
    v-if="isVisible"
    class="bg-slate-950 text-white border-b-4 border-slate-950"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="[containerClass]">
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <!-- Left Brutalist Manifesto Poster -->
        <div
          class="lg:col-span-5 bg-amber-300 text-slate-950 border-4 border-white p-8 space-y-4"
          :class="isHeaderCentered(false) ? 'text-center' : 'text-left'"
        >
          <span
            class="inline-block bg-slate-950 text-amber-300 px-3 py-1 text-xs font-black uppercase tracking-widest"
          >
            THE ADVANTAGE
          </span>
          <h2
            class="text-3xl md:text-5xl font-black uppercase tracking-tight leading-none text-slate-950"
            :style="headingStyle"
          >
            {{ headingText }}
          </h2>
          <p class="text-sm font-bold text-slate-900 leading-relaxed" :style="subheadingStyle">
            {{ subheadingText }}
          </p>
        </div>

        <!-- Right Stacked Hard-Shadow Strips -->
        <div class="lg:col-span-7 space-y-4">
          <div
            v-for="item in visiblePillars"
            :key="item.index"
            class="bg-slate-900 border-4 border-white p-6 shadow-[6px_6px_0px_0px_rgb(var(--color-primary-600))] flex items-center gap-5"
            :class="[cardVariantOverrideClass, cardFrameClass]"
            :style="cardSurfaceStyle"
          >
            <span
              class="inline-flex w-14 h-14 bg-primary-600 text-white border-2 border-white font-black text-xl items-center justify-center shrink-0"
            >
              0{{ item.index }}
            </span>
            <div>
              <h3 class="text-lg font-black uppercase tracking-wide text-white mb-1">
                {{ item.title }}
              </h3>
              <p class="text-sm text-slate-300 leading-relaxed" :style="subheadingStyle">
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
  isHeaderCentered,
  cardSurfaceStyle,
  cardFrameClass,
  cardVariantOverrideClass,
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
