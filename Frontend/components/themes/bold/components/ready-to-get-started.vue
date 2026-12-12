<template>
  <section
    v-if="isVisible"
    class="bg-amber-300 text-slate-950 border-y-4 border-slate-950"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div :class="layoutClass">
        <div :class="alignment === 'center' ? 'max-w-2xl mx-auto text-center' : 'max-w-2xl'">
          <h2
            class="text-3xl md:text-5xl font-black uppercase tracking-tight text-slate-950 mb-4"
            :style="headingStyle"
          >
            {{ headingText }}
          </h2>
          <p class="text-base font-bold text-slate-900" :style="subheadingStyle">
            {{ subheadingText }}
          </p>
        </div>

        <div
          class="flex flex-wrap gap-4 shrink-0"
          :class="alignment === 'center' ? 'justify-center mt-8' : ''"
        >
          <NuxtLink
            :to="primaryCtaTo"
            class="px-7 py-3.5 text-sm"
            :class="getButtonVariantClass(buttonStyleVariant, 'bold')"
            :style="buttonStyle"
          >
            {{ primaryCtaLabel }}
          </NuxtLink>
          <NuxtLink
            to="/jobs"
            class="px-7 py-3.5 bg-white border-4 border-slate-950 text-slate-950 font-black uppercase text-sm hover:bg-slate-950 hover:text-white transition"
          >
            {{ secondaryButtonText }}
          </NuxtLink>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { getButtonVariantClass, getSectionSpacingClass } from '~/utils/themeTokens';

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
  buttonStyleVariant,
} = useComponentSettings('ready-to-get-started', {
  heading_text: 'Stop Scrolling. Start Applying.',
  subheading_text: 'Build your profile in under three minutes or publish a job today.',
  button_text: 'Join Free Now',
  secondary_button_text: 'View All Jobs',
});

const { activeSession } = usePortalNavigation();
const primaryCtaTo = computed(() =>
  activeSession.value.isLoggedIn ? activeSession.value.dashboardPath : '/employee/register',
);
const primaryCtaLabel = computed(() =>
  activeSession.value.isLoggedIn ? 'Dashboard' : buttonText.value,
);

const layoutClass = computed(() =>
  alignment.value === 'split'
    ? 'flex flex-col lg:flex-row lg:items-center lg:justify-between gap-8'
    : alignment.value === 'left'
      ? 'flex flex-col items-start gap-8'
      : 'flex flex-col items-center',
);
</script>
