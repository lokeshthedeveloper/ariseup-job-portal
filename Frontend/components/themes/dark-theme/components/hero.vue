<template>
  <section
    v-if="isVisible"
    class="relative overflow-hidden border-b border-slate-800 text-slate-100"
    :class="[getHeroPaddingClass(sectionHeight), sectionFrameClass]"
    :style="bannerAppearance.style"
  >
    <div :class="['relative z-10', containerClass]">
      <div
        class="grid gap-12 items-center"
        :class="
          mediaPosition === 'left' || mediaPosition === 'right'
            ? 'grid-cols-1 lg:grid-cols-12'
            : 'grid-cols-1'
        "
      >
        <div
          class="space-y-6"
          :class="[
            mediaPosition === 'left' || mediaPosition === 'right' ? 'lg:col-span-7' : '',
            mediaPosition === 'left' ? 'lg:order-2' : '',
            textAlignment === 'center' &&
            (mediaPosition === 'none' || mediaPosition === 'background')
              ? 'text-center max-w-3xl mx-auto'
              : '',
          ]"
        >
          <span
            class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full text-xs font-bold uppercase tracking-widest bg-primary-500/15 text-primary-300 border border-primary-500/30"
          >
            <span class="w-2 h-2 rounded-full bg-primary-400 animate-pulse" />
            {{ companyName }} Talent Network
          </span>
          <h1
            class="text-4xl md:text-6xl font-extrabold tracking-tight text-white leading-tight"
            :style="headingStyle"
          >
            {{ headingText }}
          </h1>
          <p class="text-lg text-slate-300 leading-relaxed max-w-2xl" :style="subheadingStyle">
            {{ subheadingText }}
          </p>

          <HeroSearchForm
            theme-slug="dark-theme"
            variant="glass"
            :dark-surface="true"
            :centered="
              textAlignment === 'center' &&
              (mediaPosition === 'none' || mediaPosition === 'background')
            "
            :search-placeholder="searchPlaceholder"
            :location-placeholder="locationPlaceholder"
            :button-text="buttonText || 'Find Jobs'"
            :button-style-variant="buttonStyleVariant"
            :button-style="buttonStyle"
          />

          <div class="flex flex-wrap gap-3">
            <NuxtLink
              to="/employer/register"
              class="px-6 py-2.5 text-xs bg-slate-900/90 border border-slate-700 hover:border-primary-400 text-slate-100 rounded-xl font-semibold transition"
            >
              {{ secondaryButtonText || 'Start Hiring' }} &rarr;
            </NuxtLink>
          </div>
        </div>

        <div
          v-if="mediaPosition === 'left' || mediaPosition === 'right'"
          class="lg:col-span-5"
          :class="mediaPosition === 'left' ? 'lg:order-1' : ''"
        >
          <div
            class="bg-slate-900/90 backdrop-blur-md border border-slate-800 rounded-2xl p-6 shadow-2xl space-y-5"
          >
            <div class="flex items-center justify-between border-b border-slate-800 pb-4">
              <span class="text-xs font-bold uppercase tracking-widest text-primary-400">
                Real-Time Index
              </span>
              <span class="text-[11px] font-mono text-emerald-400">LIVE</span>
            </div>
            <div class="grid grid-cols-2 gap-4">
              <div class="p-4 rounded-xl bg-slate-950/90 border border-slate-800">
                <p class="text-3xl font-extrabold text-white">{{ activeJobsCount }}</p>
                <p class="text-xs text-slate-400 mt-1">Active Positions</p>
              </div>
              <div class="p-4 rounded-xl bg-slate-950/90 border border-slate-800">
                <p class="text-3xl font-extrabold text-primary-400">{{ hiringCompaniesCount }}</p>
                <p class="text-xs text-slate-400 mt-1">Verified Employers</p>
              </div>
            </div>
            <div class="pt-1 flex items-center justify-between text-xs text-slate-400">
              <span>Direct tenant applications</span>
              <NuxtLink
                to="/employee/register"
                class="text-primary-400 font-semibold hover:underline"
              >
                Join Portal &rarr;
              </NuxtLink>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import HeroSearchForm from '~/components/website/shared/HeroSearchForm.vue';
import { getHeroPaddingClass } from '~/utils/themeTokens';

const {
  isVisible,
  headingText,
  subheadingText,
  buttonText,
  secondaryButtonText,
  searchPlaceholder,
  locationPlaceholder,
  headingStyle,
  subheadingStyle,
  buttonStyle,
  textAlignment,
  containerClass,
  sectionFrameClass,
  mediaPosition,
  sectionHeight,
  buttonStyleVariant,
  bannerAppearance,
} = useComponentSettings('hero-section', {
  heading_text: 'Build What Matters Next',
  subheading_text:
    'Connect directly with high-growth hiring teams across engineering, product, and operations.',
  button_text: 'Explore Roles',
  secondary_button_text: 'For Employers',
});

const { companyName } = usePortalNavigation();
const { activeJobsCount, hiringCompaniesCount } = usePortalPublicSummary();
</script>
