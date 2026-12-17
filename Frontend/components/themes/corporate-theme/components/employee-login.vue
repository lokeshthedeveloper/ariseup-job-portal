<template>
  <section
    v-if="isVisible"
    class="bg-slate-100 text-slate-900"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div
      :class="[containerClass, formLayout === 'wide' && !contentWidth ? 'section-width-wide' : '']"
    >
      <div
        v-if="formLayout === 'centered' || mediaPosition === 'none'"
        class="max-w-lg mx-auto space-y-6"
      >
        <div class="border-b border-slate-300 pb-4">
          <h1 class="text-3xl font-bold text-slate-950" :style="headingStyle">
            {{ headingText || title }}
          </h1>
          <p class="text-sm text-slate-600 mt-1" :style="subheadingStyle">
            {{ subheadingText || subtitle }}
          </p>
        </div>
        <div
          class="bg-white border border-slate-300 border-t-4 border-t-primary-700 rounded-xs p-6 md:p-8"
          :class="[cardVariantOverrideClass, cardFrameClass]"
          :style="cardSurfaceStyle"
        >
          <slot />
        </div>
      </div>

      <div v-else class="grid gap-8 lg:grid-cols-12 items-start">
        <div
          class="lg:col-span-5 bg-slate-900 text-white border border-slate-800 p-8 space-y-5"
          :class="mediaPosition === 'left' ? 'lg:order-2' : ''"
        >
          <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-primary-400">
            Enterprise Candidate Access
          </p>
          <h1 class="text-3xl font-bold text-white" :style="headingStyle">
            {{ headingText || title }}
          </h1>
          <p class="text-sm text-slate-300 leading-relaxed" :style="subheadingStyle">
            {{ subheadingText || subtitle }}
          </p>
          <SectionMediaSlot
            v-if="sectionImageUrl"
            variant="auth"
            :src="sectionImageUrl"
            :size="sectionImageSize"
            :alt="company?.name || 'Candidate Portal'"
          />
          <div class="pt-4 border-t border-slate-800">
            <p class="text-[11px] uppercase tracking-wider text-slate-400">Authorized Portal</p>
            <p class="mt-1 text-base font-bold text-white">{{ company?.name || 'Your Portal' }}</p>
          </div>
        </div>

        <div
          class="lg:col-span-7 flex justify-center"
          :class="mediaPosition === 'left' ? 'lg:order-1' : ''"
        >
          <div
            class="w-full bg-white border border-slate-300 border-t-4 border-t-primary-700 rounded-xs p-6 md:p-8"
            :class="[
              cardWidth ? '' : formLayout === 'wide' ? 'max-w-2xl' : 'max-w-lg',
              cardVariantOverrideClass,
              cardFrameClass,
            ]"
            :style="cardSurfaceStyle"
          >
            <slot />
          </div>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { getSectionSpacingClass } from '~/utils/themeTokens';
import SectionMediaSlot from '~/components/website/shared/SectionMediaSlot.vue';
const {
  isVisible,
  headingText,
  subheadingText,
  containerStyle,
  contentWidth,
  containerClass,
  sectionFrameClass,
  headingStyle,
  subheadingStyle,
  formLayout,
  mediaPosition,
  spacing,
  sectionImageUrl,
  sectionImageSize,
  cardWidth,
  cardSurfaceStyle,
  cardFrameClass,
  cardVariantOverrideClass,
} = useComponentSettings('employee-login', {
  heading_text: 'Candidate Sign In',
  subheading_text: 'Verified credentials required for tenant workspace access.',
});

defineProps<{
  company?: { name?: string | null } | null;
  title: string;
  subtitle: string;
}>();
</script>
