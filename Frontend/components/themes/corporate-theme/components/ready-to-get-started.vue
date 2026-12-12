<template>
  <section
    v-if="isVisible"
    class="bg-slate-900 text-white border-t-4 border-t-primary-700"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-8">
        <div class="max-w-2xl" :class="alignment === 'center' ? 'lg:mx-auto lg:text-center' : ''">
          <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-primary-400 mb-2">
            Enterprise Action
          </p>
          <h2 class="text-3xl md:text-4xl font-bold text-white mb-3" :style="headingStyle">
            {{ headingText }}
          </h2>
          <p class="text-sm text-slate-300 leading-relaxed" :style="subheadingStyle">
            {{ subheadingText }}
          </p>
        </div>

        <div
          class="flex flex-wrap gap-3 shrink-0"
          :class="alignment === 'center' ? 'justify-center' : ''"
        >
          <NuxtLink
            :to="primaryCtaTo"
            class="px-6 py-3"
            :class="getButtonVariantClass(buttonStyleVariant || 'sharp', 'corporate-theme')"
            :style="buttonStyle"
          >
            {{ primaryCtaLabel }}
          </NuxtLink>
          <NuxtLink
            to="/employer/register"
            class="px-6 py-3 border-2 border-white text-white hover:bg-white hover:text-slate-900 rounded-xs text-xs font-bold uppercase tracking-wider transition"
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
  heading_text: 'Partner With Verified Hiring Teams',
  subheading_text: 'Register as a candidate or establish an enterprise employer desk.',
  button_text: 'Candidate Registration',
  secondary_button_text: 'Employer Registration',
});

const { activeSession } = usePortalNavigation();
const primaryCtaTo = computed(() =>
  activeSession.value.isLoggedIn ? activeSession.value.dashboardPath : '/employee/register',
);
const primaryCtaLabel = computed(() =>
  activeSession.value.isLoggedIn ? 'Open Dashboard' : buttonText.value,
);
</script>
