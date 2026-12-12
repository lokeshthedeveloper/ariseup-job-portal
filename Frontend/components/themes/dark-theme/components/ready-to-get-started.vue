<template>
  <section
    v-if="isVisible"
    class="bg-slate-950 text-white border-b border-slate-800"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div
        class="bg-slate-900 border border-slate-800 rounded-3xl p-8 md:p-14 shadow-2xl"
        :class="layoutClass"
      >
        <div :class="alignment === 'center' ? 'max-w-2xl mx-auto text-center' : 'max-w-2xl'">
          <span class="text-xs font-bold uppercase tracking-widest text-primary-400">
            Get Started
          </span>
          <h2
            class="text-3xl md:text-5xl font-bold tracking-tight text-white mt-2 mb-4"
            :style="headingStyle"
          >
            {{ headingText }}
          </h2>
          <p class="text-base md:text-lg text-slate-300 leading-relaxed" :style="subheadingStyle">
            {{ subheadingText }}
          </p>
        </div>

        <div
          class="flex flex-wrap gap-3 shrink-0"
          :class="alignment === 'center' ? 'justify-center mt-8' : ''"
        >
          <NuxtLink
            :to="primaryCtaTo"
            class="px-7 py-3.5 text-sm"
            :class="getButtonVariantClass(buttonStyleVariant, 'dark-theme')"
            :style="buttonStyle"
          >
            {{ primaryCtaLabel }}
          </NuxtLink>
          <NuxtLink
            to="/jobs"
            class="px-7 py-3.5 rounded-xl bg-slate-950 border border-slate-700 text-slate-200 hover:border-primary-400 text-sm font-semibold transition"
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
  heading_text: 'Launch Your Next Opportunity',
  subheading_text:
    'Join candidates and hiring teams operating on one unified recruitment workspace.',
  button_text: 'Create Account',
  secondary_button_text: 'Explore Jobs',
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
