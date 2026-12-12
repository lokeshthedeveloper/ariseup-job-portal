<template>
  <section
    v-if="isVisible"
    class="bg-white text-white"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <!-- Sleek Horizontal App Dock Bar -->
      <div
        class="bg-zinc-950 rounded-3xl p-8 md:p-10 shadow-2xl flex flex-col lg:flex-row lg:items-center justify-between gap-6"
      >
        <div class="space-y-2 max-w-xl">
          <span
            class="inline-flex px-3 py-1 rounded-full bg-white/10 text-xs font-bold text-zinc-300"
          >
            Start Today
          </span>
          <h2
            class="text-2xl md:text-4xl font-extrabold tracking-tight text-white"
            :style="headingStyle"
          >
            {{ headingText }}
          </h2>
          <p class="text-sm text-zinc-400 leading-relaxed" :style="subheadingStyle">
            {{ subheadingText }}
          </p>
        </div>

        <div class="flex flex-wrap gap-3 shrink-0">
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
</script>
