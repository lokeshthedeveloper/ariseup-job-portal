<template>
  <section
    v-if="isVisible"
    class="relative overflow-hidden border-b border-slate-200 transition-all"
    :class="[
      getHeroPaddingClass(sectionHeight),
      sectionFrameClass,
      bannerAppearance.isDarkSurface ? 'text-white' : 'text-slate-900',
    ]"
    :style="bannerAppearance.style"
  >
    <div :class="['relative z-10', containerClass]">
      <div
        class="grid gap-10 items-center"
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
            class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full text-xs font-semibold uppercase tracking-wider border"
            :class="
              bannerAppearance.isDarkSurface
                ? 'bg-white/15 text-white border-white/25 backdrop-blur-xs'
                : 'bg-primary-50 text-primary-700 border-primary-100'
            "
          >
            {{ companyName }} Careers
          </span>

          <h1
            class="text-4xl md:text-5xl lg:text-[3.25rem] font-extrabold tracking-tight leading-[1.12]"
            :class="bannerAppearance.isDarkSurface ? 'text-white' : 'text-slate-900'"
            :style="headingStyle"
          >
            {{ headingText }}
          </h1>

          <p
            class="text-base md:text-lg leading-relaxed max-w-2xl"
            :class="[
              bannerAppearance.isDarkSurface ? 'text-white/85' : 'text-slate-600',
              textAlignment === 'center' &&
              (mediaPosition === 'none' || mediaPosition === 'background')
                ? 'mx-auto'
                : '',
            ]"
            :style="subheadingStyle"
          >
            {{ subheadingText }}
          </p>

          <HeroSearchForm
            theme-slug="default-theme"
            variant="floating"
            :dark-surface="bannerAppearance.isDarkSurface"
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

          <div
            class="flex flex-wrap gap-3 pt-1"
            :class="
              textAlignment === 'center' &&
              (mediaPosition === 'none' || mediaPosition === 'background')
                ? 'justify-center'
                : ''
            "
          >
            <NuxtLink
              to="/companies"
              class="px-5 py-2.5 text-xs font-semibold rounded-lg transition border"
              :class="
                bannerAppearance.isDarkSurface
                  ? 'bg-white/10 hover:bg-white/20 text-white border-white/25'
                  : 'bg-white hover:bg-slate-50 text-slate-700 border-slate-300'
              "
            >
              {{ secondaryButtonText || 'Explore Hiring Companies' }}
            </NuxtLink>
          </div>
        </div>

        <div
          v-if="mediaPosition === 'left' || mediaPosition === 'right'"
          class="lg:col-span-5"
          :class="mediaPosition === 'left' ? 'lg:order-1' : ''"
        >
          <div
            class="rounded-2xl p-6 space-y-5 shadow-xl border backdrop-blur-md"
            :class="
              bannerAppearance.isDarkSurface
                ? 'bg-slate-950/75 border-white/15 text-white'
                : 'bg-white/95 border-slate-200 text-slate-900'
            "
          >
            <div class="flex items-center justify-between">
              <p
                class="text-xs font-bold uppercase tracking-wider"
                :class="bannerAppearance.isDarkSurface ? 'text-primary-300' : 'text-primary-600'"
              >
                Live Portal Pulse
              </p>
              <span
                class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold"
                :class="
                  bannerAppearance.isDarkSurface
                    ? 'bg-emerald-500/20 text-emerald-300'
                    : 'bg-emerald-50 text-emerald-700'
                "
              >
                Active
              </span>
            </div>

            <div class="grid grid-cols-2 gap-4">
              <div
                class="rounded-xl p-4 border"
                :class="
                  bannerAppearance.isDarkSurface
                    ? 'bg-white/10 border-white/10'
                    : 'bg-slate-50 border-slate-200'
                "
              >
                <p class="text-3xl font-extrabold">{{ activeJobsCount }}</p>
                <p
                  class="text-xs mt-1"
                  :class="bannerAppearance.isDarkSurface ? 'text-slate-300' : 'text-slate-500'"
                >
                  Open Positions
                </p>
              </div>
              <div
                class="rounded-xl p-4 border"
                :class="
                  bannerAppearance.isDarkSurface
                    ? 'bg-white/10 border-white/10'
                    : 'bg-slate-50 border-slate-200'
                "
              >
                <p
                  class="text-3xl font-extrabold"
                  :class="bannerAppearance.isDarkSurface ? 'text-primary-300' : 'text-primary-600'"
                >
                  {{ hiringCompaniesCount }}
                </p>
                <p
                  class="text-xs mt-1"
                  :class="bannerAppearance.isDarkSurface ? 'text-slate-300' : 'text-slate-500'"
                >
                  Hiring Companies
                </p>
              </div>
            </div>

            <NuxtLink
              to="/employee/register"
              class="block text-center py-3 rounded-xl text-xs font-bold transition"
              :class="
                bannerAppearance.isDarkSurface
                  ? 'bg-primary-500 hover:bg-primary-400 text-white'
                  : 'bg-primary-600 hover:bg-primary-700 text-white'
              "
            >
              Upload Resume &amp; Apply &rarr;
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
  heading_text: 'Find The Job That Fits Your Life',
  subheading_text:
    'Resume-ready career opportunities and verified employers on one transparent hiring platform.',
  button_text: 'Find Jobs',
  secondary_button_text: 'View Companies',
});

const { companyName } = usePortalNavigation();
const { activeJobsCount, hiringCompaniesCount } = usePortalPublicSummary();
</script>
