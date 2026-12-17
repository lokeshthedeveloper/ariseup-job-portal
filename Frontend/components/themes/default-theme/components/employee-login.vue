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
        <div class="text-center space-y-2">
          <h1 class="text-3xl font-bold text-slate-900" :style="headingStyle">
            {{ headingText || title }}
          </h1>
          <p class="text-sm text-slate-600" :style="subheadingStyle">
            {{ subheadingText || subtitle }}
          </p>
        </div>
        <div
          class="p-6 md:p-8"
          :class="[
            getCardVariantClass(cardStyle, 'default-theme'),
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
            class="inline-flex rounded-full bg-white px-4 py-1 text-xs font-semibold uppercase tracking-wider text-primary-700 border border-slate-200"
          >
            Candidate Portal
          </span>
          <h1 class="text-4xl font-bold tracking-tight text-slate-900" :style="headingStyle">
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
          <div class="p-5" :class="getCardVariantClass(cardStyle, 'default-theme')">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Workspace</p>
            <p class="mt-1.5 text-lg font-bold text-slate-900">
              {{ company?.name || 'Your Portal' }}
            </p>
          </div>
        </div>

        <div
          class="lg:col-span-7 flex justify-center"
          :class="mediaPosition === 'left' ? 'lg:order-1' : ''"
        >
          <div
            class="w-full p-6 md:p-8"
            :class="[
              getCardVariantClass(cardStyle, 'default-theme'),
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
  heading_text: 'Candidate Sign In',
  subheading_text: 'Sign in with your portal credentials to access saved jobs and applications.',
});

defineProps<{
  company?: { name?: string | null } | null;
  title: string;
  subtitle: string;
}>();
</script>
