<template>
  <section
    v-if="isVisible"
    class="bg-white text-white"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div
        class="bg-gradient-to-br from-primary-600 via-secondary-600 to-slate-900 rounded-[2.5rem] p-8 md:p-14 shadow-2xl"
        :class="layoutClass"
      >
        <div :class="alignment === 'center' ? 'max-w-2xl mx-auto text-center' : 'max-w-2xl'">
          <h2 class="text-3xl md:text-5xl font-extrabold tracking-tight mb-4" :style="headingStyle">
            {{ headingText }}
          </h2>
          <p class="text-base md:text-lg text-white/85 leading-relaxed" :style="subheadingStyle">
            {{ subheadingText }}
          </p>
        </div>

        <div
          class="flex flex-wrap gap-3 shrink-0"
          :class="alignment === 'center' ? 'justify-center mt-8' : ''"
        >
          <NuxtLink
            :to="primaryCtaTo"
            class="px-7 py-3.5 rounded-2xl bg-white text-primary-700 font-extrabold text-sm hover:bg-primary-50 shadow-xl transition"
            :style="buttonStyle"
          >
            {{ primaryCtaLabel }}
          </NuxtLink>
          <NuxtLink
            to="/jobs"
            class="px-7 py-3.5 rounded-2xl border-2 border-white/60 text-white font-bold text-sm hover:border-white transition"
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
} = useComponentSettings('ready-to-get-started', {
  heading_text: 'Turn Ambition Into Action',
  subheading_text:
    'Showcase your craft, follow interviews cleanly, and connect with hiring managers.',
  button_text: 'Get Started Free',
  secondary_button_text: 'Explore Roles',
});

const { activeSession } = usePortalNavigation();
const primaryCtaTo = computed(() =>
  activeSession.value.isLoggedIn ? activeSession.value.dashboardPath : '/employee/register',
);
const primaryCtaLabel = computed(() =>
  activeSession.value.isLoggedIn ? 'Open Studio' : buttonText.value,
);

const layoutClass = computed(() =>
  alignment.value === 'split'
    ? 'flex flex-col lg:flex-row lg:items-center lg:justify-between gap-8'
    : alignment.value === 'left'
      ? 'flex flex-col items-start gap-8'
      : 'flex flex-col items-center',
);
</script>
