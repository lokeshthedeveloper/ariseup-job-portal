<template>
  <section
    v-if="isVisible"
    class="bg-stone-900 text-stone-100 border-y-4 border-primary-700"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <!-- Framed Editorial Proclamation Card -->
      <div class="border border-stone-700 p-8 md:p-14 text-center max-w-4xl mx-auto space-y-6">
        <p class="text-xs italic text-primary-300">Invitation to the Portal</p>
        <h2 class="text-3xl md:text-4xl font-serif font-bold text-stone-50" :style="headingStyle">
          {{ headingText }}
        </h2>
        <div class="w-16 border-t border-stone-600 mx-auto" />
        <p
          class="text-base text-stone-300 leading-relaxed max-w-xl mx-auto"
          :style="subheadingStyle"
        >
          {{ subheadingText }}
        </p>

        <div class="flex flex-wrap justify-center gap-3 font-sans pt-2">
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
</script>
