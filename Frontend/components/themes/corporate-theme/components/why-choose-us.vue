<template>
  <section
    v-if="isVisible"
    class="bg-slate-100 border-b border-slate-300 text-slate-900"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="[containerClass]">
      <div
        class="flex gap-4 border-b-2 border-slate-900 pb-5 mb-0"
        :class="
          isHeaderCentered(false)
            ? 'flex-col items-center text-center'
            : 'flex-col md:flex-row md:items-end justify-between text-left'
        "
      >
        <div>
          <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-primary-700 mb-1.5">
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

      <!-- Hairline Architectural Ledger Matrix -->
      <div
        class="grid grid-cols-1 bg-slate-300 border-x border-b border-slate-300 gap-px"
        :class="visiblePillars.length === 3 ? 'md:grid-cols-3' : 'md:grid-cols-2 lg:grid-cols-4'"
      >
        <div
          v-for="item in visiblePillars"
          :key="item.index"
          class="bg-white p-7 flex flex-col justify-between gap-5 border-t-4 border-t-primary-700"
          :class="[cardVariantOverrideClass, cardFrameClass]"
          :style="cardSurfaceStyle"
        >
          <div class="flex items-center justify-between gap-2">
            <span class="text-[11px] font-bold uppercase tracking-[0.2em] text-slate-400">
              {{ item.index }} // STANDARD
            </span>
            <span
              class="w-8 h-8 bg-slate-900 text-white text-xs font-bold flex items-center justify-center shrink-0"
            >
              <span v-if="iconLayout === 'numbered'">{{ item.index }}</span>
              <PillarIcon v-else :index="item.index" />
            </span>
          </div>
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
  heading_text: 'Corporate Recruitment Framework',
  subheading_text: 'Consistent evaluation, transparent tracking, and verified company records.',
});

const { pillars } = usePortalHighlights();
const visiblePillars = computed(() => {
  const cols = String(settings.value?.columns || '4');
  return cols === '3' ? pillars.slice(0, 3) : pillars.slice(0, 4);
});
</script>
