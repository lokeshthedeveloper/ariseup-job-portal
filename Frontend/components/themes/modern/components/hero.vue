<template>
  <section
    v-if="isVisible"
    class="bg-white border-b border-zinc-200/80 transition-all"
    :class="[getHeroPaddingClass(sectionHeight), sectionFrameClass]"
  >
    <div :class="containerClass">
      <div
        class="rounded-[2rem] p-8 md:p-12 lg:p-14 border shadow-xl shadow-zinc-200/40 relative overflow-hidden grid gap-10 items-center"
        :class="[
          bannerAppearance.isDarkSurface
            ? 'border-zinc-800 text-white'
            : 'border-zinc-200/80 text-zinc-900',
          mediaPosition === 'left' || mediaPosition === 'right'
            ? 'grid-cols-1 lg:grid-cols-12'
            : 'grid-cols-1',
        ]"
        :style="bannerAppearance.style"
      >
        <div
          class="space-y-6 relative z-10"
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
            class="inline-flex items-center gap-2 px-3 py-1 rounded-full border text-xs font-bold"
            :class="
              bannerAppearance.isDarkSurface
                ? 'bg-white/15 border-white/20 text-white'
                : 'bg-white/90 border-zinc-200 text-zinc-700'
            "
          >
            <span class="w-2 h-2 rounded-full bg-primary-500" />
            {{ companyName }} Hiring Platform
          </span>

          <h1
            class="text-4xl md:text-6xl font-extrabold tracking-tight leading-[1.06]"
            :class="bannerAppearance.isDarkSurface ? 'text-white' : 'text-zinc-950'"
            :style="headingStyle"
          >
            {{ headingText }}
          </h1>

          <p
            class="text-base md:text-lg leading-relaxed max-w-2xl"
            :class="bannerAppearance.isDarkSurface ? 'text-white/85' : 'text-zinc-600'"
            :style="subheadingStyle"
          >
            {{ subheadingText }}
          </p>

          <HeroSearchForm
            theme-slug="modern"
            variant="floating"
            :dark-surface="bannerAppearance.isDarkSurface"
            :centered="
              textAlignment === 'center' &&
              (mediaPosition === 'none' || mediaPosition === 'background')
            "
            :search-placeholder="searchPlaceholder"
            :location-placeholder="locationPlaceholder"
            :button-text="buttonText || 'Find Jobs'"
            :button-style-variant="buttonStyleVariant || 'pill'"
            :button-style="buttonStyle"
          />
        </div>

        <div
          v-if="mediaPosition === 'left' || mediaPosition === 'right'"
          class="lg:col-span-5 relative z-10"
          :class="mediaPosition === 'left' ? 'lg:order-1' : ''"
        >
          <div
            class="rounded-3xl p-6 shadow-xl border space-y-4 backdrop-blur-md"
            :class="
              bannerAppearance.isDarkSurface
                ? 'bg-zinc-950/80 border-white/15 text-white'
                : 'bg-white/95 border-zinc-200/80 text-zinc-900'
            "
          >
            <div class="flex items-center justify-between text-xs">
              <span class="font-bold">Portal Pulse</span>
              <span class="text-primary-500 font-semibold">Updated Live</span>
            </div>
            <div class="grid grid-cols-2 gap-3">
              <div
                class="rounded-2xl p-4 border"
                :class="
                  bannerAppearance.isDarkSurface
                    ? 'bg-white/10 border-white/10'
                    : 'bg-zinc-50 border-zinc-200/80'
                "
              >
                <p class="text-2xl font-extrabold">{{ activeJobsCount }}</p>
                <p class="text-xs opacity-70 mt-0.5">Live Jobs</p>
              </div>
              <div
                class="rounded-2xl p-4 border"
                :class="
                  bannerAppearance.isDarkSurface
                    ? 'bg-white/10 border-white/10'
                    : 'bg-zinc-50 border-zinc-200/80'
                "
              >
                <p class="text-2xl font-extrabold text-primary-500">{{ hiringCompaniesCount }}</p>
                <p class="text-xs opacity-70 mt-0.5">Hiring Teams</p>
              </div>
            </div>
            <NuxtLink
              to="/employee/register"
              class="block text-center py-2.5 rounded-full text-xs font-bold bg-zinc-950 text-white hover:bg-primary-600 transition"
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
  heading_text: 'Faster Path to Your Next Role',
  subheading_text: 'Clean search, verified hiring teams, and transparent application tracking.',
  button_text: 'Search Jobs',
  secondary_button_text: 'Sign Up',
});

const { companyName } = usePortalNavigation();
const { activeJobsCount, hiringCompaniesCount } = usePortalPublicSummary();
</script>
