<template>
  <section
    v-if="isVisible"
    class="border-b-2 border-slate-300 relative overflow-hidden"
    :class="[getHeroPaddingClass(sectionHeight), sectionFrameClass]"
    :style="bannerAppearance.style"
  >
    <div :class="['relative z-10', containerClass]">
      <div
        class="grid gap-8 items-stretch"
        :class="
          mediaPosition === 'left' || mediaPosition === 'right'
            ? 'grid-cols-1 lg:grid-cols-12'
            : 'grid-cols-1'
        "
      >
        <div
          class="bg-white/95 backdrop-blur-sm border border-slate-300 border-t-4 border-t-primary-700 p-8 md:p-10 flex flex-col justify-between space-y-6"
          :class="[
            mediaPosition === 'left' || mediaPosition === 'right' ? 'lg:col-span-7' : '',
            mediaPosition === 'left' ? 'lg:order-2' : '',
            textAlignment === 'center' &&
            (mediaPosition === 'none' || mediaPosition === 'background')
              ? 'text-center items-center'
              : '',
          ]"
        >
          <div class="space-y-4">
            <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-primary-700">
              {{ companyName }} &middot; Enterprise Recruitment
            </p>
            <h1
              class="text-3xl md:text-5xl font-bold tracking-tight text-slate-950"
              :style="headingStyle"
            >
              {{ headingText }}
            </h1>
            <p class="text-base text-slate-600 leading-relaxed" :style="subheadingStyle">
              {{ subheadingText }}
            </p>
          </div>

          <HeroSearchForm
            theme-slug="corporate-theme"
            variant="bordered"
            :centered="
              textAlignment === 'center' &&
              (mediaPosition === 'none' || mediaPosition === 'background')
            "
            :search-placeholder="searchPlaceholder"
            :location-placeholder="locationPlaceholder"
            :button-text="buttonText || 'Search Roles'"
            :button-style-variant="buttonStyleVariant || 'sharp'"
            :button-style="buttonStyle"
          />
        </div>

        <div
          v-if="mediaPosition === 'left' || mediaPosition === 'right'"
          class="lg:col-span-5 bg-slate-900/95 text-white border border-slate-800 p-8 flex flex-col justify-between"
          :class="mediaPosition === 'left' ? 'lg:order-1' : ''"
        >
          <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-primary-400 mb-4">
              Portal Readiness
            </p>
            <div class="divide-y divide-slate-800">
              <div class="py-3.5 flex items-center justify-between">
                <span class="text-xs uppercase tracking-wider text-slate-400">Published Jobs</span>
                <span class="text-2xl font-bold text-white">{{ activeJobsCount }}</span>
              </div>
              <div class="py-3.5 flex items-center justify-between">
                <span class="text-xs uppercase tracking-wider text-slate-400">
                  Active Employers
                </span>
                <span class="text-2xl font-bold text-white">{{ hiringCompaniesCount }}</span>
              </div>
            </div>
          </div>
          <div class="space-y-2.5 mt-6">
            <NuxtLink
              to="/employee/login"
              class="block w-full py-3 bg-primary-700 hover:bg-primary-600 text-center text-xs font-bold uppercase tracking-widest transition"
            >
              Access Candidate Workspace &rarr;
            </NuxtLink>
            <NuxtLink
              to="/employer/register"
              class="block w-full py-3 border border-slate-600 hover:border-white text-center text-xs font-bold uppercase tracking-widest transition"
            >
              {{ secondaryButtonText || 'Employer Registration' }}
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
  heading_text: 'Enterprise Talent Acquisition Without Friction',
  subheading_text:
    'Structured hiring workflows connecting verified candidates directly with decision makers.',
  button_text: 'Find Jobs',
  secondary_button_text: 'Employer Registration',
});

const { companyName } = usePortalNavigation();
const { activeJobsCount, hiringCompaniesCount } = usePortalPublicSummary();
</script>
