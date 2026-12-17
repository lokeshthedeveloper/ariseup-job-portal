<template>
  <section
    v-if="isVisible"
    class="bg-white border-b border-zinc-200/80 text-zinc-900"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="[containerClass]">
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
        <div
          class="lg:col-span-4 lg:sticky lg:top-24 space-y-3"
          :class="isHeaderCentered(false) ? 'text-center' : 'text-left'"
        >
          <span
            class="inline-flex px-3 py-1 rounded-full bg-zinc-100 text-xs font-bold text-zinc-700"
          >
            Capabilities
          </span>
          <h2
            class="text-3xl md:text-4xl font-extrabold tracking-tight text-zinc-950"
            :style="headingStyle"
          >
            {{ headingText }}
          </h2>
          <p class="text-base text-zinc-500 leading-relaxed" :style="subheadingStyle">
            {{ subheadingText }}
          </p>
        </div>

        <!-- Crisp Vertical Hairline Stream (Zero Boxy Cards) -->
        <div
          class="lg:col-span-8 rounded-2xl border border-zinc-200 bg-zinc-50/60 divide-y divide-zinc-200 overflow-hidden"
        >
          <div
            v-for="item in visiblePillars"
            :key="item.index"
            class="p-6 md:p-7 hover:bg-white transition flex items-start justify-between gap-5"
            :class="[cardVariantOverrideClass, cardFrameClass]"
            :style="cardSurfaceStyle"
          >
            <div class="flex items-start gap-4">
              <span
                class="w-10 h-10 rounded-full bg-zinc-950 text-white text-xs font-bold flex items-center justify-center shrink-0 mt-0.5"
              >
                <span v-if="iconLayout === 'numbered'">{{ item.index }}</span>
                <PillarIcon v-else :index="item.index" />
              </span>
              <div>
                <h3 class="text-base font-bold text-zinc-950 mb-1">{{ item.title }}</h3>
                <p class="text-sm text-zinc-500 leading-relaxed" :style="subheadingStyle">
                  {{ item.description }}
                </p>
              </div>
            </div>
            <span class="text-xs font-bold text-zinc-300 shrink-0">{{ item.index }}</span>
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
  heading_text: 'Built Like a Modern Product',
  subheading_text: 'Fast search, unified applications, and crisp status clarity.',
});

const { pillars } = usePortalHighlights();
const visiblePillars = computed(() => {
  const cols = String(settings.value?.columns || '4');
  return cols === '3' ? pillars.slice(0, 3) : pillars.slice(0, 4);
});
</script>
