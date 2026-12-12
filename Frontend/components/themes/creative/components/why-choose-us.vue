<template>
  <section
    v-if="isVisible"
    class="bg-white border-b border-primary-100 text-slate-900"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div class="text-center max-w-2xl mx-auto mb-12">
        <span
          class="inline-block px-4 py-1 rounded-full bg-gradient-to-r from-primary-100 to-secondary-100 text-primary-800 text-xs font-extrabold uppercase tracking-wider mb-3"
        >
          Highlights
        </span>
        <h2 class="text-3xl md:text-4xl font-extrabold text-slate-950 mb-3" :style="headingStyle">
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
          class="p-7 hover:-translate-y-1 hover:shadow-xl transition"
          :class="[
            getCardVariantClass(cardStyle, 'creative'),
            iconLayout === 'left' ? 'flex items-start gap-4' : '',
          ]"
        >
          <div
            class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-primary-600 to-secondary-600 text-white font-extrabold flex items-center justify-center shadow-md shrink-0"
            :class="iconLayout === 'left' ? '' : 'mb-5'"
          >
            <span v-if="iconLayout === 'numbered'">{{ item.index }}</span>
            <PillarIcon v-else :index="item.index" />
          </div>
          <div>
            <h3 class="text-lg font-extrabold text-slate-950 mb-2">{{ item.title }}</h3>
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
} = useComponentSettings('why-choose-us', {
  heading_text: 'Built to Stand Out',
  subheading_text: 'Expressive candidate profiles paired with responsive recruiter pipelines.',
});

const { pillars } = usePortalHighlights();
const visiblePillars = computed(() => {
  const cols = String(settings.value?.columns || '4');
  return cols === '3' ? pillars.slice(0, 3) : pillars.slice(0, 4);
});
</script>
