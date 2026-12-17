<template>
  <section
    v-if="isVisible"
    class="bg-zinc-50 text-zinc-900"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div
      :class="[containerClass, formLayout === 'wide' && !contentWidth ? 'section-width-wide' : '']"
    >
      <div
        v-if="formLayout === 'centered' || mediaPosition === 'none'"
        class="max-w-md mx-auto space-y-6"
      >
        <div class="text-center space-y-2">
          <h1 class="text-3xl font-extrabold tracking-tight text-zinc-950" :style="headingStyle">
            {{ headingText || title }}
          </h1>
          <p class="text-sm text-zinc-500" :style="subheadingStyle">
            {{ subheadingText || subtitle }}
          </p>
        </div>
        <div
          class="p-6 md:p-8"
          :class="[
            getCardVariantClass(cardStyle, 'modern'),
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
            class="inline-flex px-3 py-1 rounded-full bg-zinc-200/80 text-xs font-bold text-zinc-800"
          >
            Account Access
          </span>
          <h1 class="text-4xl font-extrabold tracking-tight text-zinc-950" :style="headingStyle">
            {{ headingText || title }}
          </h1>
          <p class="text-base text-zinc-500 leading-relaxed" :style="subheadingStyle">
            {{ subheadingText || subtitle }}
          </p>
          <SectionMediaSlot
            v-if="sectionImageUrl"
            variant="auth"
            :src="sectionImageUrl"
            :size="sectionImageSize"
            :alt="company?.name || 'Candidate Portal'"
          />
          <div class="p-5" :class="getCardVariantClass(cardStyle, 'modern')">
            <p class="text-xs font-medium text-zinc-400">Tenant Domain</p>
            <p class="mt-1 text-base font-bold text-zinc-950">
              {{ company?.name || 'Your Portal' }}
            </p>
          </div>
        </div>

        <div
          class="lg:col-span-7 flex justify-center"
          :class="mediaPosition === 'left' ? 'lg:order-1' : ''"
        >
          <div
            class="w-full p-6 md:p-8 shadow-xl shadow-zinc-200/50"
            :class="[
              getCardVariantClass(cardStyle, 'modern'),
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
  heading_text: 'Sign In',
  subheading_text: 'Enter your details to open your candidate workspace.',
});

defineProps<{
  company?: { name?: string | null } | null;
  title: string;
  subtitle: string;
}>();
</script>
