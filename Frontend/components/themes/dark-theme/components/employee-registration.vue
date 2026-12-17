<template>
  <section
    v-if="isVisible"
    class="bg-slate-950 text-slate-100 relative overflow-hidden"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div
      class="pointer-events-none absolute -top-24 -left-24 w-80 h-80 rounded-full bg-primary-600/20 blur-3xl"
    />
    <div
      class="relative z-10"
      :class="[containerClass, formLayout === 'wide' && !contentWidth ? 'section-width-wide' : '']"
    >
      <div
        v-if="formLayout === 'centered' || mediaPosition === 'none'"
        class="max-w-xl mx-auto space-y-6"
      >
        <div class="text-center space-y-2">
          <h1 class="text-3xl font-bold text-white" :style="headingStyle">
            {{ headingText || title }}
          </h1>
          <p class="text-sm text-slate-400" :style="subheadingStyle">
            {{ subheadingText || subtitle }}
          </p>
        </div>
        <div
          class="p-6 md:p-8"
          :class="[
            getCardVariantClass(cardStyle, 'dark-theme'),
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
            class="inline-flex px-3.5 py-1 rounded-full bg-primary-500/15 border border-primary-500/30 text-xs font-bold uppercase tracking-widest text-primary-300"
          >
            Join Network
          </span>
          <h1 class="text-4xl font-bold tracking-tight text-white" :style="headingStyle">
            {{ headingText || title }}
          </h1>
          <p class="text-base text-slate-300 leading-relaxed" :style="subheadingStyle">
            {{ subheadingText || subtitle }}
          </p>
          <SectionMediaSlot
            v-if="sectionImageUrl"
            variant="auth"
            :src="sectionImageUrl"
            :size="sectionImageSize"
            :alt="company?.name || 'Candidate Portal'"
          />
          <div class="p-5" :class="getCardVariantClass(cardStyle, 'dark-theme')">
            <p class="text-xs uppercase tracking-widest text-slate-400">Tenant</p>
            <p class="mt-1.5 text-lg font-bold text-white">{{ company?.name || 'Your Portal' }}</p>
          </div>
        </div>

        <div
          class="lg:col-span-7 flex justify-center"
          :class="mediaPosition === 'left' ? 'lg:order-1' : ''"
        >
          <div
            class="w-full p-6 md:p-8"
            :class="[
              getCardVariantClass(cardStyle, 'dark-theme'),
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
  heading_text: 'Create Candidate Account',
  subheading_text: 'Join directly on this portal and build your reusable resume.',
});

defineProps<{
  company?: { name?: string | null } | null;
  title: string;
  subtitle: string;
}>();
</script>
