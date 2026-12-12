<template>
  <section
    v-if="isVisible"
    class="text-white border-b border-slate-800 relative overflow-hidden"
    :class="[getHeroPaddingClass(sectionHeight), sectionFrameClass]"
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
            class="inline-block border-l-4 border-primary-500 pl-3 text-xs font-bold uppercase tracking-[0.2em] text-primary-300"
          >
            {{ companyName }} Executive Portal
          </span>
          <h1
            class="text-4xl md:text-5xl font-bold tracking-tight text-white leading-tight"
            :style="headingStyle"
          >
            {{ headingText }}
          </h1>
          <p class="text-lg text-slate-300 leading-relaxed max-w-2xl" :style="subheadingStyle">
            {{ subheadingText }}
          </p>

          <HeroSearchForm
            theme-slug="professional"
            variant="floating"
            :dark-surface="true"
            :centered="
              textAlignment === 'center' &&
              (mediaPosition === 'none' || mediaPosition === 'background')
            "
            :search-placeholder="searchPlaceholder"
            :location-placeholder="locationPlaceholder"
            :button-text="buttonText || 'Search Roles'"
            :button-style-variant="buttonStyleVariant"
            :button-style="buttonStyle"
          />
        </div>

        <div
          v-if="mediaPosition === 'left' || mediaPosition === 'right'"
          class="lg:col-span-5"
          :class="mediaPosition === 'left' ? 'lg:order-1' : ''"
        >
          <div
            class="bg-white text-slate-900 rounded-lg p-7 border-l-4 border-l-primary-600 shadow-2xl space-y-4"
          >
            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">
              Active Directory Overview
            </p>
            <div class="grid grid-cols-2 gap-4">
              <div class="p-4 bg-slate-50 rounded-md border border-slate-200">
                <p class="text-2xl font-bold text-primary-700">{{ activeJobsCount }}</p>
                <p class="text-xs text-slate-500 mt-1">Open Roles</p>
              </div>
              <div class="p-4 bg-slate-50 rounded-md border border-slate-200">
                <p class="text-2xl font-bold text-slate-900">{{ hiringCompaniesCount }}</p>
                <p class="text-xs text-slate-500 mt-1">Partner Firms</p>
              </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
              <NuxtLink
                to="/employee/register"
                class="py-2.5 text-center rounded-md bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800 transition"
              >
                Candidate ID
              </NuxtLink>
              <NuxtLink
                to="/employer/login"
                class="py-2.5 text-center rounded-md border border-slate-300 text-slate-700 text-xs font-semibold hover:bg-slate-50 transition"
              >
                {{ secondaryButtonText || 'Employer Portal' }}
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
  heading_text: 'Strategic Careers & Executive Hiring',
  subheading_text:
    'Trusted recruitment platform connecting qualified professionals with industry leaders.',
  button_text: 'Browse Positions',
  secondary_button_text: 'Employer Portal',
});

const { companyName } = usePortalNavigation();
const { activeJobsCount, hiringCompaniesCount } = usePortalPublicSummary();
</script>
