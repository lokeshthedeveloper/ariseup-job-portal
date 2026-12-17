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

      <div v-else class="grid gap-10 lg:grid-cols-12 items-start">
        <div
          class="lg:col-span-5 space-y-5 lg:sticky lg:top-24"
          :class="mediaPosition === 'left' ? 'lg:order-2' : ''"
        >
          <span
            class="inline-flex rounded-full bg-white px-4 py-1 text-xs font-semibold uppercase tracking-wider text-primary-700 border border-slate-200"
          >
            Create Profile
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
          <div class="grid gap-3 sm:grid-cols-2">
            <div class="p-4" :class="getCardVariantClass(cardStyle, 'default-theme')">
              <p class="text-xs font-semibold text-slate-500">Portal</p>
              <p class="mt-1 font-bold text-slate-900 truncate">
                {{ company?.name || 'Your Portal' }}
              </p>
            </div>
            <div class="p-4 rounded-xl bg-slate-900 text-white">
              <p class="text-xs font-semibold text-slate-300">Scope</p>
              <p class="mt-1 font-bold">Direct Applications</p>
            </div>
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
  heading_text: 'Candidate Registration',
  subheading_text: 'Create your account once and manage applications seamlessly.',
});

defineProps<{
  company?: { name?: string | null } | null;
  title: string;
  subtitle: string;
}>();
</script>
