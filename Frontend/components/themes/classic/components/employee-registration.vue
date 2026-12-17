<template>
  <section
    v-if="isVisible"
    class="bg-stone-100 text-stone-900 font-serif"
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
          <h1 class="text-3xl font-bold text-stone-900" :style="headingStyle">
            {{ headingText || title }}
          </h1>
          <p class="text-sm text-stone-600" :style="subheadingStyle">
            {{ subheadingText || subtitle }}
          </p>
        </div>
        <div
          class="bg-white border-2 border-stone-300 rounded-md p-6 md:p-8 font-sans"
          :class="[cardVariantOverrideClass, cardFrameClass]"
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
          <p class="text-xs italic text-primary-700">New Membership</p>
          <h1 class="text-4xl font-bold text-stone-900" :style="headingStyle">
            {{ headingText || title }}
          </h1>
          <div class="w-16 border-t-2 border-primary-700" />
          <p class="text-base text-stone-700 leading-relaxed" :style="subheadingStyle">
            {{ subheadingText || subtitle }}
          </p>
          <SectionMediaSlot
            v-if="sectionImageUrl"
            variant="auth"
            :src="sectionImageUrl"
            :size="sectionImageSize"
            :alt="company?.name || 'Candidate Portal'"
          />
          <div class="bg-white border border-stone-300 rounded-md p-5">
            <p class="text-xs italic text-stone-500">Organization</p>
            <p class="mt-1 text-lg font-bold text-stone-900">
              {{ company?.name || 'Your Portal' }}
            </p>
          </div>
        </div>

        <div
          class="lg:col-span-7 flex justify-center font-sans"
          :class="mediaPosition === 'left' ? 'lg:order-1' : ''"
        >
          <div
            class="w-full bg-white border-2 border-stone-300 rounded-md p-6 md:p-8 shadow-xs"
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
  heading_text: 'Register Membership',
  subheading_text: 'Create your distinguished career folio in a few thoughtful steps.',
});

defineProps<{
  company?: { name?: string | null } | null;
  title: string;
  subtitle: string;
}>();
</script>
