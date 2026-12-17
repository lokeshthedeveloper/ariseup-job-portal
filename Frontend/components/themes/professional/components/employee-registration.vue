<template>
  <section
    v-if="isVisible"
    class="bg-slate-50 text-slate-900"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div
      :class="[containerClass, formLayout === 'wide' && !contentWidth ? 'section-width-wide' : '']"
    >
      <div
        v-if="formLayout === 'centered' || mediaPosition === 'none'"
        class="max-w-xl mx-auto space-y-6"
      >
        <div class="border-l-4 border-primary-600 pl-4">
          <h1 class="text-3xl font-bold text-slate-900" :style="headingStyle">
            {{ headingText || title }}
          </h1>
          <p class="text-sm text-slate-600 mt-1" :style="subheadingStyle">
            {{ subheadingText || subtitle }}
          </p>
        </div>
        <div
          class="bg-white border border-slate-200 rounded-lg p-6 md:p-8 shadow-md"
          :class="[cardVariantOverrideClass, cardFrameClass]"
          :style="cardSurfaceStyle"
        >
          <slot />
        </div>
      </div>

      <div v-else class="grid gap-10 lg:grid-cols-12 items-start">
        <div
          class="lg:col-span-5 bg-slate-900 text-white rounded-lg p-8 border-l-4 border-l-primary-500 space-y-5 lg:sticky lg:top-24"
          :class="mediaPosition === 'left' ? 'lg:order-2' : ''"
        >
          <p class="text-xs font-bold uppercase tracking-[0.2em] text-primary-300">
            Executive Onboarding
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
            <p class="text-xs text-slate-400">Host Portal</p>
            <p class="mt-1 text-base font-bold text-white">{{ company?.name || 'Your Portal' }}</p>
          </div>
        </div>

        <div
          class="lg:col-span-7 flex justify-center"
          :class="mediaPosition === 'left' ? 'lg:order-1' : ''"
        >
          <div
            class="w-full bg-white border border-slate-200 rounded-lg p-6 md:p-8 shadow-md"
            :class="[
              cardWidth ? '' : formLayout === 'wide' ? 'max-w-2xl' : 'max-w-xl',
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
} = useComponentSettings('employee-registration', {
  heading_text: 'Candidate Profile Registration',
  subheading_text: 'Register to manage applications, interviews, and saved roles.',
});

defineProps<{
  company?: { name?: string | null } | null;
  title: string;
  subtitle: string;
}>();
</script>
