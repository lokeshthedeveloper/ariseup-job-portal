<template>
  <section
    v-if="isVisible"
    class="bg-slate-950 border-b border-slate-800 text-slate-100"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="[containerClass]">
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-stretch">
        <!-- Left Spotlight Lead Card -->
        <div
          v-if="leadPillar"
          class="lg:col-span-5 rounded-2xl bg-gradient-to-br from-slate-900 via-slate-900 to-primary-950/60 border border-slate-800 p-8 flex flex-col justify-between gap-8 relative overflow-hidden"
          :class="[cardVariantOverrideClass, cardFrameClass]"
          :style="cardSurfaceStyle"
        >
          <div class="space-y-4" :class="[isHeaderCentered(false) ? 'text-center' : 'text-left']">
            <span
              class="inline-flex items-center gap-2 text-[11px] font-mono uppercase tracking-widest text-primary-300 bg-primary-500/10 border border-primary-500/30 px-3 py-1 rounded-full"
            >
              <span class="w-1.5 h-1.5 rounded-full bg-primary-400" />
              Platform Advantage
            </span>
            <h2 class="text-3xl md:text-4xl font-bold text-white" :style="headingStyle">
              {{ headingText }}
            </h2>
            <p class="text-sm text-slate-400 leading-relaxed" :style="subheadingStyle">
              {{ subheadingText }}
            </p>
          </div>

          <div class="pt-6 border-t border-slate-800 flex items-start gap-4">
            <span
              class="w-11 h-11 rounded-xl bg-primary-500/15 border border-primary-500/30 text-primary-300 font-mono text-sm font-bold flex items-center justify-center shrink-0"
            >
              <span v-if="iconLayout === 'numbered'">{{ leadPillar.index }}</span>
              <PillarIcon v-else :index="leadPillar.index" />
            </span>
            <div>
              <p class="text-[11px] font-mono text-primary-300 mb-1">CAP_{{ leadPillar.index }}</p>
              <h3 class="text-lg font-bold text-white mb-1">{{ leadPillar.title }}</h3>
              <p class="text-sm text-slate-400 leading-relaxed" :style="subheadingStyle">
                {{ leadPillar.description }}
              </p>
            </div>
          </div>
        </div>

        <!-- Right Stacked Telemetry Strips -->
        <div class="lg:col-span-7 flex flex-col justify-between gap-4">
          <div
            v-for="item in secondaryPillars"
            :key="item.index"
            class="flex-1 rounded-2xl p-6 bg-slate-900/80 border border-slate-800 hover:border-primary-500/60 transition flex items-start gap-5"
            :class="[cardVariantOverrideClass, cardFrameClass]"
            :style="cardSurfaceStyle"
          >
            <div
              class="w-11 h-11 rounded-xl bg-slate-950 border border-slate-700 text-primary-300 font-mono text-sm font-bold flex items-center justify-center shrink-0"
            >
              <span v-if="iconLayout === 'numbered'">{{ item.index }}</span>
              <PillarIcon v-else :index="item.index" />
            </div>
            <div class="min-w-0 flex-1">
              <div class="flex items-center justify-between gap-2 mb-1">
                <h3 class="text-base font-bold text-white">{{ item.title }}</h3>
                <span class="text-[11px] font-mono text-slate-500 shrink-0">
                  SYS_{{ item.index }}
                </span>
              </div>
              <p class="text-sm text-slate-400 leading-relaxed" :style="subheadingStyle">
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
  heading_text: 'Engineered for Modern Hiring',
  subheading_text: 'Clear workflows built for serious candidates and fast-moving teams.',
});

const { pillars } = usePortalHighlights();
const visiblePillars = computed(() => {
  const cols = String(settings.value?.columns || '4');
  return cols === '3' ? pillars.slice(0, 3) : pillars.slice(0, 4);
});
const leadPillar = computed(() => visiblePillars.value[0] || null);
const secondaryPillars = computed(() => visiblePillars.value.slice(1));
</script>
