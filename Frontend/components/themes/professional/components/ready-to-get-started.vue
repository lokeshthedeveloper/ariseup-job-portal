<template>
  <section
    v-if="isVisible"
    class="bg-slate-900 text-white border-t border-slate-800"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div
        class="bg-slate-800/70 border border-slate-700 border-l-4 border-l-primary-500 rounded-lg p-8 md:p-12"
        :class="layoutClass"
      >
        <div :class="alignment === 'center' ? 'max-w-2xl mx-auto text-center' : 'max-w-2xl'">
          <p class="text-xs font-bold uppercase tracking-[0.2em] text-primary-300 mb-2">
            Next Step
          </p>
          <h2 class="text-3xl md:text-4xl font-bold text-white mb-3" :style="headingStyle">
            {{ headingText }}
          </h2>
          <p class="text-base text-slate-300 leading-relaxed" :style="subheadingStyle">
            {{ subheadingText }}
          </p>
        </div>

        <div
          class="flex flex-wrap gap-3 shrink-0"
          :class="alignment === 'center' ? 'justify-center mt-8' : ''"
        >
          <NuxtLink
            :to="primaryCtaTo"
            class="px-6 py-3 text-sm"
            :class="getButtonVariantClass(buttonStyleVariant, 'professional')"
            :style="buttonStyle"
          >
            {{ primaryCtaLabel }}
          </NuxtLink>
          <NuxtLink
            to="/employer/register"
            class="px-6 py-3 rounded-lg bg-slate-900 border border-slate-600 text-white hover:bg-slate-700 text-sm font-semibold transition"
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
  heading_text: 'Connect With Verified Talent & Leaders',
  subheading_text: 'Structured onboarding for both job seekers and recruitment teams.',
  button_text: 'Candidate Sign Up',
  secondary_button_text: 'Employer Registration',
});

const { activeSession } = usePortalNavigation();
const primaryCtaTo = computed(() =>
  activeSession.value.isLoggedIn ? activeSession.value.dashboardPath : '/employee/register',
);
const primaryCtaLabel = computed(() =>
  activeSession.value.isLoggedIn ? 'Open Workspace' : buttonText.value,
);

const layoutClass = computed(() =>
  alignment.value === 'split'
    ? 'flex flex-col lg:flex-row lg:items-center lg:justify-between gap-8'
    : alignment.value === 'left'
      ? 'flex flex-col items-start gap-8'
      : 'flex flex-col items-center',
);
</script>
