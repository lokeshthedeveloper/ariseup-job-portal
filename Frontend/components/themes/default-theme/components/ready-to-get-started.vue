<template>
  <section
    v-if="isVisible"
    class="bg-gradient-to-r from-primary-600 via-primary-700 to-secondary-700 text-white relative overflow-hidden"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <SectionMediaSlot
      v-if="sectionImageUrl && sectionImageSize === 'backdrop'"
      variant="backdrop"
      :src="sectionImageUrl"
      size="cover"
    />
    <div :class="[containerClass, 'relative z-10']">
      <div :class="getShowcaseCardClass(true)" :style="cardSurfaceStyle">
        <div :class="layoutClass">
          <div :class="alignment === 'center' ? 'max-w-2xl mx-auto text-center' : 'max-w-2xl'">
            <h2 class="text-3xl md:text-5xl font-bold tracking-tight mb-4" :style="headingStyle">
              {{ headingText }}
            </h2>
            <p class="text-lg text-white/85 leading-relaxed" :style="subheadingStyle">
              {{ subheadingText }}
            </p>
          </div>

          <div
            class="flex flex-wrap gap-3 shrink-0"
            :class="alignment === 'center' ? 'justify-center mt-8' : ''"
          >
            <NuxtLink
              :to="primaryCtaTo"
              class="px-7 py-3.5 rounded-xl bg-white text-primary-700 font-bold text-sm hover:bg-primary-50 shadow-lg transition"
              :style="buttonStyle"
            >
              {{ primaryCtaLabel }}
            </NuxtLink>
            <NuxtLink
              to="/jobs"
              class="px-7 py-3.5 rounded-xl border-2 border-white/70 text-white font-semibold text-sm hover:bg-white/10 transition"
            >
              {{ secondaryButtonText }}
            </NuxtLink>
          </div>
        </div>
      </div>
      <SectionMediaSlot
        v-if="sectionImageUrl && sectionImageSize !== 'backdrop'"
        variant="banner"
        :src="sectionImageUrl"
        :size="sectionImageSize"
        :alt="headingText"
      />
    </div>
  </section>
</template>

<script setup lang="ts">
import SectionMediaSlot from '~/components/website/shared/SectionMediaSlot.vue';
import { computed } from 'vue';
import { getSectionSpacingClass } from '~/utils/themeTokens';

const {
  isVisible,
  headingText,
  subheadingText,
  buttonText,
  secondaryButtonText,
  containerStyle,
  containerClass,
  sectionFrameClass,
  headingStyle,
  subheadingStyle,
  buttonStyle,
  alignment,
  spacing,
  sectionImageUrl,
  sectionImageSize,
  cardSurfaceStyle,
  getShowcaseCardClass,
} = useComponentSettings('ready-to-get-started', {
  heading_text: 'Ready to Get Started?',
  subheading_text: 'Create your profile or publish an opening to connect with verified talent.',
  button_text: 'Create Free Account',
  secondary_button_text: 'Browse Jobs',
});

const { activeSession } = usePortalNavigation();
const primaryCtaTo = computed(() =>
  activeSession.value.isLoggedIn ? activeSession.value.dashboardPath : '/employee/register',
);
const primaryCtaLabel = computed(() =>
  activeSession.value.isLoggedIn ? 'Open Dashboard' : buttonText.value,
);

const layoutClass = computed(() =>
  alignment.value === 'split'
    ? 'flex flex-col lg:flex-row lg:items-center lg:justify-between gap-8'
    : alignment.value === 'left'
      ? 'flex flex-col items-start gap-8'
      : 'flex flex-col items-center',
);
</script>
