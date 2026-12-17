<template>
  <section
    v-if="isVisible"
    class="bg-slate-950 text-white border-b border-slate-800 relative overflow-hidden"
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
        <!-- Split Cyber Console with Right Readiness Checklist -->
        <div
          class="bg-slate-900 border border-slate-800 rounded-3xl p-8 md:p-12 shadow-2xl grid grid-cols-1 lg:grid-cols-12 gap-8 items-center"
        >
          <div class="lg:col-span-7 space-y-5">
            <span
              class="inline-flex items-center gap-2 text-[11px] font-mono uppercase tracking-widest text-primary-300 bg-primary-500/10 border border-primary-500/30 px-3 py-1 rounded-full"
            >
              <span class="w-1.5 h-1.5 rounded-full bg-emerald-400" />
              Ready to Deploy
            </span>
            <h2
              class="text-3xl md:text-4xl font-bold tracking-tight text-white"
              :style="headingStyle"
            >
              {{ headingText }}
            </h2>
            <p class="text-base text-slate-300 leading-relaxed max-w-xl" :style="subheadingStyle">
              {{ subheadingText }}
            </p>
            <div class="flex flex-wrap gap-3 pt-2">
              <NuxtLink
                :to="primaryCtaTo"
                class="px-7 py-3.5 text-sm"
                :class="getButtonVariantClass(buttonStyleVariant, 'dark-theme')"
                :style="buttonStyle"
              >
                {{ primaryCtaLabel }}
              </NuxtLink>
              <NuxtLink
                to="/jobs"
                class="px-7 py-3.5 rounded-xl bg-slate-950 border border-slate-700 text-slate-200 hover:border-primary-400 text-sm font-semibold transition"
              >
                {{ secondaryButtonText }}
              </NuxtLink>
            </div>
          </div>

          <div
            class="lg:col-span-5 rounded-2xl bg-slate-950/90 border border-slate-800 p-6 space-y-4"
          >
            <p class="text-[11px] font-mono uppercase tracking-widest text-slate-400">
              WORKSPACE_CAPABILITIES
            </p>
            <ul class="space-y-3 text-sm text-slate-200">
              <li class="flex items-center gap-3">
                <span class="w-2 h-2 rounded-full bg-primary-400 shrink-0" />
                Direct verified employer job postings
              </li>
              <li class="flex items-center gap-3">
                <span class="w-2 h-2 rounded-full bg-primary-400 shrink-0" />
                One saved profile & instant resume builder
              </li>
              <li class="flex items-center gap-3">
                <span class="w-2 h-2 rounded-full bg-primary-400 shrink-0" />
                Real-time ATS stage & interview tracking
              </li>
            </ul>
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
  heading_text: 'Launch Your Next Opportunity',
  subheading_text:
    'Join candidates and hiring teams operating on one unified recruitment workspace.',
  button_text: 'Create Account',
  secondary_button_text: 'Explore Jobs',
});

const { activeSession } = usePortalNavigation();
const primaryCtaTo = computed(() =>
  activeSession.value.isLoggedIn ? activeSession.value.dashboardPath : '/employee/register',
);
const primaryCtaLabel = computed(() =>
  activeSession.value.isLoggedIn ? 'Open Dashboard' : buttonText.value,
);
</script>
