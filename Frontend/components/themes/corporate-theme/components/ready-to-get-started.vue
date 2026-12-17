<template>
  <section
    v-if="isVisible"
    class="bg-slate-100 text-slate-900 border-t-4 border-t-primary-700 relative overflow-hidden"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <SectionMediaSlot
      v-if="sectionImageUrl && sectionImageSize === 'backdrop'"
      variant="backdrop"
      :src="sectionImageUrl"
      size="cover"
    />
    <div :class="[containerClass, 'space-y-6', 'relative z-10']">
      <div :class="getShowcaseCardClass(false)" :style="cardSurfaceStyle">
        <div
          class="flex flex-col md:flex-row md:items-end justify-between gap-4 border-b border-slate-300 pb-4"
        >
          <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-primary-700 mb-1">
              Enterprise Action
            </p>
            <h2 class="text-2xl md:text-3xl font-bold text-slate-950" :style="headingStyle">
              {{ headingText }}
            </h2>
          </div>
          <p class="text-sm text-slate-600 max-w-md" :style="subheadingStyle">
            {{ subheadingText }}
          </p>
        </div>

        <!-- Dual-Track Enterprise Decision Matrix -->
        <div class="grid grid-cols-1 md:grid-cols-2 border border-slate-300 bg-white">
          <div
            class="p-8 border-b md:border-b-0 md:border-r border-slate-300 flex flex-col justify-between gap-5"
          >
            <div>
              <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-slate-400">
                TRACK 01 // CANDIDATES
              </span>
              <h3 class="text-xl font-bold text-slate-950 mt-1 mb-2">Build a Candidate Dossier</h3>
              <p class="text-sm text-slate-600 leading-relaxed">
                Submit verified credentials once and follow every corporate interview round
                seamlessly.
              </p>
            </div>
            <div>
              <NuxtLink
                :to="primaryCtaTo"
                class="inline-block px-6 py-3"
                :class="getButtonVariantClass(buttonStyleVariant || 'sharp', 'corporate-theme')"
                :style="buttonStyle"
              >
                {{ primaryCtaLabel }}
              </NuxtLink>
            </div>
          </div>

          <div class="p-8 bg-slate-900 text-white flex flex-col justify-between gap-5">
            <div>
              <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-primary-400">
                TRACK 02 // EMPLOYERS
              </span>
              <h3 class="text-xl font-bold text-white mt-1 mb-2">Launch a Hiring Desk</h3>
              <p class="text-sm text-slate-300 leading-relaxed">
                Publish structured openings, invite department recruiters, and manage candidate
                pipelines.
              </p>
            </div>
            <div>
              <NuxtLink
                to="/employer/register"
                class="inline-block px-6 py-3 border-2 border-white text-white hover:bg-white hover:text-slate-900 rounded-xs text-xs font-bold uppercase tracking-wider transition"
              >
                {{ secondaryButtonText }}
              </NuxtLink>
            </div>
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
