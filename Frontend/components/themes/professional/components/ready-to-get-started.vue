<template>
  <section
    v-if="isVisible"
    class="bg-slate-900 text-white border-t border-slate-800 relative overflow-hidden"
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
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
          <div class="lg:col-span-7 border-l-4 border-l-primary-500 pl-6 space-y-2">
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-primary-300">Next Step</p>
            <h2 class="text-3xl md:text-4xl font-bold text-white" :style="headingStyle">
              {{ headingText }}
            </h2>
            <p class="text-sm text-slate-300 leading-relaxed max-w-xl" :style="subheadingStyle">
              {{ subheadingText }}
            </p>
          </div>

          <div class="lg:col-span-5 grid grid-cols-1 sm:grid-cols-2 gap-3">
            <NuxtLink
              :to="primaryCtaTo"
              class="bg-slate-800 hover:bg-primary-600 border border-slate-700 hover:border-primary-500 rounded-lg p-5 transition flex flex-col justify-between gap-3"
              :style="buttonStyle"
            >
              <span class="text-[11px] font-bold uppercase tracking-wider text-primary-300">
                Candidates
              </span>
              <span class="text-sm font-bold text-white">{{ primaryCtaLabel }} &rarr;</span>
            </NuxtLink>
            <NuxtLink
              to="/employer/register"
              class="bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-lg p-5 transition flex flex-col justify-between gap-3"
            >
              <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                Employers
              </span>
              <span class="text-sm font-bold text-white">{{ secondaryButtonText }} &rarr;</span>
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
  spacing,
  sectionImageUrl,
  sectionImageSize,
  cardSurfaceStyle,
  getShowcaseCardClass,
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
</script>
