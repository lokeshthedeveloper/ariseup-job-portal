<template>
  <section
    v-if="isVisible"
    class="relative overflow-hidden transition-all"
    :class="[getHeroPaddingClass(sectionHeight), sectionFrameClass]"
    :style="bannerAppearance.style"
  >
    <div :class="['relative z-10', containerClass]">
      <div
        class="rounded-[2rem] p-8 md:p-12 shadow-sm border grid gap-10 items-center transition-all"
        :class="[
          bannerAppearance.hasBannerImage
            ? 'bg-slate-950/70 backdrop-blur-md border-white/15 text-white'
            : 'bg-white/90 backdrop-blur-sm border-slate-200/80 text-slate-800',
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
            class="inline-block px-4 py-1 rounded-full text-xs font-semibold"
            :class="
              bannerAppearance.hasBannerImage
                ? 'bg-white/15 text-white'
                : 'bg-primary-50 text-primary-600 border border-primary-100'
            "
          >
            {{ companyName }} Hiring Hub
          </span>

          <h1
            class="text-4xl md:text-5xl font-bold tracking-tight leading-tight"
            :class="bannerAppearance.hasBannerImage ? 'text-white' : 'text-slate-900'"
            :style="headingStyle"
          >
            {{ headingText }}
          </h1>

          <p
            class="text-base md:text-lg leading-relaxed max-w-2xl"
            :class="bannerAppearance.hasBannerImage ? 'text-slate-200' : 'text-slate-600'"
            :style="subheadingStyle"
          >
            {{ subheadingText }}
          </p>

          <HeroSearchForm
            theme-slug="light-theme"
            variant="pill"
            :dark-surface="bannerAppearance.hasBannerImage"
            :centered="
              textAlignment === 'center' &&
              (mediaPosition === 'none' || mediaPosition === 'background')
            "
            :search-placeholder="searchPlaceholder"
            :location-placeholder="locationPlaceholder"
            :button-text="buttonText || 'Search Jobs'"
            :button-style-variant="buttonStyleVariant || 'pill'"
            :button-style="buttonStyle"
          />
        </div>

        <div
          v-if="mediaPosition === 'left' || mediaPosition === 'right'"
          class="lg:col-span-5"
          :class="mediaPosition === 'left' ? 'lg:order-1' : ''"
        >
          <div class="grid grid-cols-2 gap-4">
            <div
              class="rounded-3xl p-6 text-center border"
              :class="
                bannerAppearance.hasBannerImage
                  ? 'bg-white/10 border-white/15'
                  : 'bg-sky-50/70 border-sky-100'
              "
            >
              <p
                class="text-3xl font-bold"
                :class="bannerAppearance.hasBannerImage ? 'text-white' : 'text-primary-600'"
              >
                {{ activeJobsCount }}
              </p>
              <p
                class="text-xs mt-1"
                :class="bannerAppearance.hasBannerImage ? 'text-slate-300' : 'text-slate-500'"
              >
                Current Openings
              </p>
            </div>
            <div
              class="rounded-3xl p-6 text-center border"
              :class="
                bannerAppearance.hasBannerImage
                  ? 'bg-white/10 border-white/15'
                  : 'bg-primary-50/60 border-primary-100'
              "
            >
              <p
                class="text-3xl font-bold"
                :class="bannerAppearance.hasBannerImage ? 'text-primary-300' : 'text-secondary-600'"
              >
                {{ hiringCompaniesCount }}
              </p>
              <p
                class="text-xs mt-1"
                :class="bannerAppearance.hasBannerImage ? 'text-slate-300' : 'text-slate-500'"
              >
                Verified Teams
              </p>
            </div>
            <NuxtLink
              to="/employee/register"
              class="col-span-2 rounded-full py-3.5 px-6 text-center text-sm font-semibold transition border"
              :class="
                bannerAppearance.hasBannerImage
                  ? 'bg-primary-500 hover:bg-primary-400 border-transparent text-white'
                  : 'bg-slate-50 hover:bg-primary-50 border-slate-200 text-slate-700 hover:text-primary-700'
              "
            >
              Create Candidate Profile &rarr;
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
  heading_text: 'Search Your Dream Career',
  subheading_text: 'Explore verified opportunities from respected teams hiring across industries.',
  button_text: 'Browse Jobs',
});

const { companyName } = usePortalNavigation();
const { activeJobsCount, hiringCompaniesCount } = usePortalPublicSummary();
</script>
