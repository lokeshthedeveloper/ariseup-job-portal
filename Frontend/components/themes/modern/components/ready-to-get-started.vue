<template>
  <section
    v-if="isVisible"
    class="bg-white text-white"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div class="bg-zinc-950 rounded-3xl p-8 md:p-14 shadow-2xl" :class="layoutClass">
        <div :class="alignment === 'center' ? 'max-w-2xl mx-auto text-center' : 'max-w-2xl'">
          <span
            class="inline-flex px-3 py-1 rounded-full bg-white/10 text-xs font-bold text-zinc-300 mb-3"
          >
            Start Today
          </span>
          <h2
            class="text-3xl md:text-5xl font-extrabold tracking-tight text-white mb-4"
            :style="headingStyle"
          >
            {{ headingText }}
          </h2>
          <p class="text-base md:text-lg text-zinc-400 leading-relaxed" :style="subheadingStyle">
            {{ subheadingText }}
          </p>
        </div>

        <div
          class="flex flex-wrap gap-3 shrink-0"
          :class="alignment === 'center' ? 'justify-center mt-8' : ''"
        >
          <NuxtLink
            :to="primaryCtaTo"
            class="px-7 py-3 text-sm"
            :class="getButtonVariantClass(buttonStyleVariant || 'pill', 'modern')"
            :style="buttonStyle"
          >
            {{ primaryCtaLabel }}
          </NuxtLink>
          <NuxtLink
            to="/jobs"
            class="px-7 py-3 rounded-full bg-zinc-900 border border-zinc-700 text-white hover:border-zinc-500 text-sm font-semibold transition"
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
  heading_text: 'Ready to Move Faster?',
  subheading_text: 'Sign up once, apply seamlessly, or launch your team hiring workflow.',
  button_text: 'Get Started',
  secondary_button_text: 'Browse Jobs',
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
