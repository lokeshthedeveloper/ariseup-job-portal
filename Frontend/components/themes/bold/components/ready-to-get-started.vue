<template>
  <section
    v-if="isVisible"
    class="bg-amber-300 text-slate-950 border-y-4 border-slate-950 relative overflow-hidden"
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
      <div :class="getShowcaseCardClass(false)" :style="cardSurfaceStyle">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
          <div class="lg:col-span-7 space-y-4">
            <span
              class="inline-block bg-slate-950 text-amber-300 px-3 py-1 text-xs font-black uppercase tracking-widest"
            >
              NEXT STEP
            </span>
            <h2
              class="text-3xl md:text-5xl font-black uppercase tracking-tight leading-none text-slate-950"
              :style="headingStyle"
            >
              {{ headingText }}
            </h2>
            <p class="text-base font-bold text-slate-900 max-w-xl" :style="subheadingStyle">
              {{ subheadingText }}
            </p>
          </div>

          <div class="lg:col-span-5 flex flex-col gap-3">
            <NuxtLink
              :to="primaryCtaTo"
              class="w-full px-7 py-4 text-sm text-center"
              :class="getButtonVariantClass(buttonStyleVariant, 'bold')"
              :style="buttonStyle"
            >
              {{ primaryCtaLabel }} &rarr;
            </NuxtLink>
            <NuxtLink
              to="/jobs"
              class="w-full px-7 py-4 bg-white border-4 border-slate-950 text-slate-950 font-black uppercase text-sm text-center hover:bg-slate-950 hover:text-white transition"
            >
              {{ secondaryButtonText }} &rarr;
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
  sectionImageUrl,
  sectionImageSize,
  cardSurfaceStyle,
  getShowcaseCardClass,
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
</script>
