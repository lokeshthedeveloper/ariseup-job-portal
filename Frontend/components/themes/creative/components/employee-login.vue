<template>
  <section
    v-if="isVisible"
    class="bg-gradient-to-br from-primary-50/80 via-white to-secondary-50/80 text-slate-900"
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
        <div class="text-center space-y-2">
          <h1 class="text-3xl font-extrabold text-slate-950" :style="headingStyle">
            {{ headingText || title }}
          </h1>
          <p class="text-sm text-slate-600" :style="subheadingStyle">
            {{ subheadingText || subtitle }}
          </p>
        </div>
        <div
          class="p-6 md:p-8"
          :class="[
            getCardVariantClass(cardStyle, 'creative'),
            cardVariantOverrideClass,
            cardFrameClass,
          ]"
          :style="cardSurfaceStyle"
        >
          <slot />
        </div>
      </div>

      <div v-else class="grid gap-10 lg:grid-cols-12 items-center">
        <div class="lg:col-span-5 space-y-5" :class="mediaPosition === 'left' ? 'lg:order-2' : ''">
          <span
            class="inline-flex px-4 py-1 rounded-full bg-gradient-to-r from-primary-100 to-secondary-100 text-xs font-extrabold uppercase tracking-wider text-primary-800"
          >
            Talent Studio
          </span>
          <h1 class="text-4xl font-extrabold text-slate-950" :style="headingStyle">
            {{ headingText || title }}
          </h1>
          <p class="text-base text-slate-600 leading-relaxed" :style="subheadingStyle">
            {{ subheadingText || subtitle }}
          </p>
          <SectionMediaSlot
            v-if="sectionImageUrl"
            variant="auth"
            :src="sectionImageUrl"
            :size="sectionImageSize"
            :alt="company?.name || 'Candidate Portal'"
          />
          <div
            class="rounded-3xl bg-gradient-to-tr from-primary-600 to-secondary-600 p-6 text-white shadow-xl"
          >
            <p class="text-xs font-bold uppercase tracking-widest text-white/80">Portal</p>
            <p class="mt-1 text-xl font-extrabold">{{ company?.name || 'Your Portal' }}</p>
          </div>
        </div>

        <div
          class="lg:col-span-7 flex justify-center"
          :class="mediaPosition === 'left' ? 'lg:order-1' : ''"
        >
          <div
            class="w-full p-6 md:p-8"
            :class="[
              getCardVariantClass(cardStyle, 'creative'),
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
} = useComponentSettings('employee-login', {
  heading_text: 'Enter Your Talent Studio',
  subheading_text:
    'Pick up applications, portfolio links, and interviews right where you left off.',
});

defineProps<{
  company?: { name?: string | null } | null;
  title: string;
  subtitle: string;
}>();
</script>
