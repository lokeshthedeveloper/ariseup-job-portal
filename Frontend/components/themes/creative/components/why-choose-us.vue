<template>
  <section
    v-if="isVisible"
    class="bg-white border-b border-primary-100 text-slate-900"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div :class="[sectionHeaderAlignClass(true), 'mb-12']">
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

      <!-- Asymmetric Studio Bento Layout -->
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
        <div
          v-if="leadPillar"
          class="lg:col-span-5 rounded-[2rem] bg-gradient-to-br from-primary-600 via-secondary-600 to-slate-900 text-white p-8 flex flex-col justify-between gap-6 shadow-xl"
          :class="[cardVariantOverrideClass, cardFrameClass]"
          :style="cardSurfaceStyle"
        >
          <div
            class="w-14 h-14 rounded-2xl bg-white/15 backdrop-blur-xs text-white font-extrabold flex items-center justify-center"
          >
            <span v-if="iconLayout === 'numbered'">{{ leadPillar.index }}</span>
            <PillarIcon v-else :index="leadPillar.index" />
          </div>
          <div class="space-y-3">
            <span class="text-xs font-bold uppercase tracking-widest text-white/75">
              Core Advantage {{ leadPillar.index }}
            </span>
            <h3 class="text-2xl font-extrabold text-white">{{ leadPillar.title }}</h3>
            <p class="text-sm text-white/85 leading-relaxed" :style="subheadingStyle">
              {{ leadPillar.description }}
            </p>
          </div>
        </div>

        <div class="lg:col-span-7 grid grid-cols-1 gap-5">
          <div
            v-for="item in secondaryPillars"
            :key="item.index"
            class="p-6 flex items-start gap-5 transition"
            :class="[
              cardStyle && cardStyle !== 'auto'
                ? getCardVariantClass(cardStyle, 'creative')
                : 'rounded-[1.75rem] border-2 border-primary-100 bg-gradient-to-r from-primary-50/40 via-white to-secondary-50/40 hover:border-secondary-300 hover:shadow-lg',
              cardVariantOverrideClass,
              cardFrameClass,
            ]"
            :style="cardSurfaceStyle"
          >
            <div
              class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-primary-600 to-secondary-600 text-white font-extrabold flex items-center justify-center shrink-0 shadow-md"
            >
              <span v-if="iconLayout === 'numbered'">{{ item.index }}</span>
              <PillarIcon v-else :index="item.index" />
            </div>
            <div>
              <h3 class="text-lg font-extrabold text-slate-950 mb-1.5">{{ item.title }}</h3>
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
import { getCardVariantClass, getSectionSpacingClass } from '~/utils/themeTokens';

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
  sectionHeaderAlignClass,
  cardSurfaceStyle,
  cardFrameClass,
  cardVariantOverrideClass,
} = useComponentSettings('why-choose-us', {
  heading_text: 'Built to Stand Out',
  subheading_text: 'Expressive candidate profiles paired with responsive recruiter pipelines.',
});

const { pillars } = usePortalHighlights();
const visiblePillars = computed(() => {
  const cols = String(settings.value?.columns || '4');
  return cols === '3' ? pillars.slice(0, 3) : pillars.slice(0, 4);
});
const leadPillar = computed(() => visiblePillars.value[0] || null);
const secondaryPillars = computed(() => visiblePillars.value.slice(1));
</script>
