<template>
  <section
    v-if="isVisible"
    class="relative overflow-hidden transition-all"
    :class="[
      getHeroPaddingClass(sectionHeight),
      sectionFrameClass,
      bannerAppearance.isDarkSurface ? 'text-white' : 'text-slate-900',
    ]"
    :style="bannerAppearance.style"
  >
    <div :class="['relative z-10', containerClass]">
      <div
        class="rounded-[2.5rem] p-8 md:p-14 border-2 shadow-2xl grid gap-10 items-center"
        :class="[
          bannerAppearance.isDarkSurface
            ? 'bg-slate-950/60 border-white/20 backdrop-blur-md text-white'
            : 'bg-gradient-to-br from-primary-700 via-secondary-700 to-slate-900 border-primary-500/20 text-white',
          mediaPosition === 'left' || mediaPosition === 'right'
            ? 'grid-cols-1 lg:grid-cols-12'
            : 'grid-cols-1',
        ]"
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
            class="inline-block px-4 py-1.5 rounded-full bg-white/15 backdrop-blur-xs text-xs font-extrabold uppercase tracking-[0.2em] text-white"
          >
            {{ companyName }} Talent Studio
          </span>
          <h1
            class="text-4xl md:text-6xl font-extrabold tracking-tight leading-tight text-white"
            :style="headingStyle"
          >
            {{ headingText }}
          </h1>
          <p class="text-lg text-white/85 leading-relaxed max-w-2xl" :style="subheadingStyle">
            {{ subheadingText }}
          </p>

          <HeroSearchForm
            theme-slug="creative"
            variant="pill"
            :dark-surface="true"
            :centered="
              textAlignment === 'center' &&
              (mediaPosition === 'none' || mediaPosition === 'background')
            "
            :search-placeholder="searchPlaceholder"
            :location-placeholder="locationPlaceholder"
            :button-text="buttonText || 'Search Roles'"
            :button-style-variant="buttonStyleVariant || 'pill'"
            :button-style="buttonStyle"
          />
        </div>

        <div
          v-if="mediaPosition === 'left' || mediaPosition === 'right'"
          class="lg:col-span-5"
          :class="mediaPosition === 'left' ? 'lg:order-1' : ''"
        >
          <div
            class="bg-white/10 backdrop-blur-md border-2 border-white/20 rounded-[2rem] p-7 space-y-5 shadow-2xl text-white"
          >
            <div class="flex items-center justify-between">
              <span class="text-xs font-bold uppercase tracking-widest text-white/80">
                Active Marketplace
              </span>
              <span class="px-3 py-1 rounded-full bg-white text-primary-700 text-xs font-extrabold">
                Hiring Now
              </span>
            </div>
            <div class="grid grid-cols-2 gap-4">
              <div class="bg-white/15 rounded-2xl p-5">
                <p class="text-3xl font-black">{{ activeJobsCount }}</p>
                <p class="text-xs text-white/80 mt-1">Open Roles</p>
              </div>
              <div class="bg-white/15 rounded-2xl p-5">
                <p class="text-3xl font-black">{{ hiringCompaniesCount }}</p>
                <p class="text-xs text-white/80 mt-1">Partner Companies</p>
              </div>
            </div>
            <NuxtLink
              to="/employee/register"
              class="block text-center py-3 rounded-2xl bg-white text-primary-700 font-extrabold text-xs hover:bg-primary-50 transition"
            >
              {{ secondaryButtonText || 'Create Candidate Profile' }} &rarr;
            </NuxtLink>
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
  heading_text: 'Work Where Your Ambition Thrives',
  subheading_text:
    'Discover inspiring careers, creative teams, and remote-first companies built around growth.',
  button_text: 'Explore Jobs',
  secondary_button_text: 'Create Account',
});

const { companyName } = usePortalNavigation();
const { activeJobsCount, hiringCompaniesCount } = usePortalPublicSummary();
</script>
