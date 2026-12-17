<template>
  <section
    v-if="isVisible"
    class="bg-sky-50/40 text-slate-800"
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
        <div class="text-center space-y-2">
          <h1 class="text-3xl font-semibold text-slate-800" :style="headingStyle">
            {{ headingText || title }}
          </h1>
          <p class="text-sm text-slate-500" :style="subheadingStyle">
            {{ subheadingText || subtitle }}
          </p>
        </div>
        <div
          class="p-6 md:p-9"
          :class="[
            getCardVariantClass(cardStyle, 'light-theme'),
            cardVariantOverrideClass,
            cardFrameClass,
          ]"
          :style="cardSurfaceStyle"
        >
          <slot />
        </div>
      </div>

      <div v-else class="grid gap-10 lg:grid-cols-12 items-start">
        <div
          class="lg:col-span-5 space-y-5 lg:sticky lg:top-24"
          :class="mediaPosition === 'left' ? 'lg:order-2' : ''"
        >
          <span
            class="inline-flex px-4 py-1 rounded-full bg-white border border-slate-200 text-xs font-medium text-primary-600"
          >
            Onboarding
          </span>
          <h1 class="text-4xl font-semibold text-slate-800" :style="headingStyle">
            {{ headingText || title }}
          </h1>
          <p class="text-base text-slate-500 leading-relaxed" :style="subheadingStyle">
            {{ subheadingText || subtitle }}
          </p>
          <SectionMediaSlot
            v-if="sectionImageUrl"
            variant="auth"
            :src="sectionImageUrl"
            :size="sectionImageSize"
            :alt="company?.name || 'Candidate Portal'"
          />
          <div class="p-5" :class="getCardVariantClass(cardStyle, 'light-theme')">
            <p class="text-xs text-slate-400">Organization</p>
            <p class="mt-1 text-lg font-semibold text-slate-800">
              {{ company?.name || 'Your Portal' }}
            </p>
          </div>
        </div>

        <div
          class="lg:col-span-7 flex justify-center"
          :class="mediaPosition === 'left' ? 'lg:order-1' : ''"
        >
          <div
            class="w-full p-6 md:p-9"
            :class="[
              getCardVariantClass(cardStyle, 'light-theme'),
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
import SectionMediaSlot from '~/components/website/shared/SectionMediaSlot.vue';
import { getCardVariantClass, getSectionSpacingClass } from '~/utils/themeTokens';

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
  cardStyle,
  mediaPosition,
  spacing,
  sectionImageUrl,
  sectionImageSize,
  cardWidth,
  cardSurfaceStyle,
  cardFrameClass,
  cardVariantOverrideClass,
} = useComponentSettings('employee-registration', {
  heading_text: 'Register Your Profile',
  subheading_text: 'Quick setup for curated role matches and clean status updates.',
});

defineProps<{
  company?: { name?: string | null } | null;
  title: string;
  subtitle: string;
}>();
</script>
