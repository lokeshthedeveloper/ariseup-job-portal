<template>
  <section
    v-if="isVisible"
    class="bg-stone-900 text-stone-100 border-y-4 border-primary-700"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div :class="layoutClass">
        <div :class="alignment === 'center' ? 'max-w-2xl mx-auto text-center' : 'max-w-2xl'">
          <p class="text-xs italic text-primary-300 mb-2">Invitation</p>
          <h2
            class="text-3xl md:text-4xl font-serif font-bold text-stone-50 mb-4"
            :style="headingStyle"
          >
            {{ headingText }}
          </h2>
          <p class="text-base text-stone-300 leading-relaxed" :style="subheadingStyle">
            {{ subheadingText }}
          </p>
        </div>

        <div
          class="flex flex-wrap gap-3 font-sans shrink-0"
          :class="alignment === 'center' ? 'justify-center mt-8' : ''"
        >
          <NuxtLink
            :to="primaryCtaTo"
            class="px-7 py-3 text-sm"
            :class="getButtonVariantClass(buttonStyleVariant, 'classic')"
            :style="buttonStyle"
          >
            {{ primaryCtaLabel }}
          </NuxtLink>
          <NuxtLink
            to="/jobs"
            class="px-7 py-3 rounded-md border border-stone-500 text-stone-100 hover:bg-stone-800 text-sm font-serif font-semibold transition"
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
  heading_text: 'Begin Your Next Tenure',
  subheading_text: 'Join distinguished candidates and verified hiring institutions.',
  button_text: 'Register Profile',
  secondary_button_text: 'Consult Open Roles',
});

const { activeSession } = usePortalNavigation();
const primaryCtaTo = computed(() =>
  activeSession.value.isLoggedIn ? activeSession.value.dashboardPath : '/employee/register',
);
const primaryCtaLabel = computed(() =>
  activeSession.value.isLoggedIn ? 'Enter Dashboard' : buttonText.value,
);

const layoutClass = computed(() =>
  alignment.value === 'split'
    ? 'flex flex-col lg:flex-row lg:items-center lg:justify-between gap-8'
    : alignment.value === 'left'
      ? 'flex flex-col items-start gap-8'
      : 'flex flex-col items-center',
);
</script>
