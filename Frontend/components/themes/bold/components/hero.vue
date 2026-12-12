<template>
  <section
    v-if="isVisible"
    class="border-b-4 border-slate-950 text-white relative overflow-hidden"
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
            class="inline-block bg-white text-slate-950 px-3.5 py-1 text-xs font-black uppercase tracking-widest"
          >
            {{ companyName }} / LIVE BOARD
          </span>
          <h1
            class="text-4xl md:text-6xl font-black uppercase tracking-tight leading-[1.02] text-white"
            :style="headingStyle"
          >
            {{ headingText }}
          </h1>
          <p class="text-lg font-medium text-white/85 max-w-2xl" :style="subheadingStyle">
            {{ subheadingText }}
          </p>

          <HeroSearchForm
            theme-slug="bold"
            variant="brutalist"
            :dark-surface="true"
            :centered="
              textAlignment === 'center' &&
              (mediaPosition === 'none' || mediaPosition === 'background')
            "
            :search-placeholder="searchPlaceholder"
            :location-placeholder="locationPlaceholder"
            :button-text="buttonText || 'FIND JOBS'"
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
            class="bg-white text-slate-950 border-4 border-slate-950 p-6 shadow-[8px_8px_0px_0px_rgb(var(--color-primary-500))] space-y-5"
          >
            <p
              class="text-xs font-black uppercase tracking-widest bg-primary-600 text-white px-2.5 py-1 inline-block"
            >
              PORTAL METRICS
            </p>
            <div class="grid grid-cols-2 gap-4">
              <div class="border-4 border-slate-950 p-4 bg-amber-100">
                <p class="text-3xl font-black text-slate-950">{{ activeJobsCount }}</p>
                <p class="text-xs font-black uppercase text-slate-700 mt-1">Open Jobs</p>
              </div>
              <div class="border-4 border-slate-950 p-4 bg-primary-50">
                <p class="text-3xl font-black text-slate-950">{{ hiringCompaniesCount }}</p>
                <p class="text-xs font-black uppercase text-slate-700 mt-1">Teams</p>
              </div>
            </div>
            <NuxtLink
              to="/employer/jobs/create"
              class="block text-center py-3 bg-slate-950 text-white text-xs font-black uppercase tracking-widest hover:bg-primary-600 transition"
            >
              {{ secondaryButtonText || 'Post Opening' }} &rarr;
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
  heading_text: 'Real Roles. Zero Fluff.',
  subheading_text: 'High-impact career opportunities straight from verified hiring teams.',
  button_text: 'Find Jobs',
  secondary_button_text: 'Post Opening',
});

const { companyName } = usePortalNavigation();
const { activeJobsCount, hiringCompaniesCount } = usePortalPublicSummary();
</script>
