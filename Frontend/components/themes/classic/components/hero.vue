<template>
  <section
    v-if="isVisible"
    class="border-b-2 border-stone-300 font-serif text-white relative overflow-hidden"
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
          class="space-y-5"
          :class="[
            mediaPosition === 'left' || mediaPosition === 'right' ? 'lg:col-span-7' : '',
            mediaPosition === 'left' ? 'lg:order-2' : '',
            textAlignment === 'center' &&
            (mediaPosition === 'none' || mediaPosition === 'background')
              ? 'text-center max-w-3xl mx-auto'
              : '',
          ]"
        >
          <p class="text-xs italic tracking-wider text-primary-200">
            {{ companyName }} &mdash; Career Folio
          </p>
          <h1 class="text-4xl md:text-5xl font-bold text-white leading-tight" :style="headingStyle">
            {{ headingText }}
          </h1>
          <div
            class="w-16 border-t-2 border-primary-300"
            :class="
              textAlignment === 'center' &&
              (mediaPosition === 'none' || mediaPosition === 'background')
                ? 'mx-auto'
                : ''
            "
          />
          <p class="text-lg text-stone-200 leading-relaxed max-w-2xl" :style="subheadingStyle">
            {{ subheadingText }}
          </p>

          <HeroSearchForm
            class="font-sans"
            theme-slug="classic"
            variant="classic"
            :dark-surface="true"
            :centered="
              textAlignment === 'center' &&
              (mediaPosition === 'none' || mediaPosition === 'background')
            "
            :search-placeholder="searchPlaceholder"
            :location-placeholder="locationPlaceholder"
            :button-text="buttonText || 'Search Directory'"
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
            class="bg-stone-50 text-stone-900 border-2 border-double border-stone-300 rounded-md p-7 space-y-5 shadow-xl"
          >
            <h3 class="font-serif text-lg font-bold text-stone-900 border-b border-stone-200 pb-3">
              Current Editions
            </h3>
            <div class="grid grid-cols-2 gap-4">
              <div class="border border-stone-200 p-4 rounded-sm bg-white">
                <p class="text-3xl font-bold text-primary-800">{{ activeJobsCount }}</p>
                <p class="text-xs font-sans text-stone-500 mt-1">Open Positions</p>
              </div>
              <div class="border border-stone-200 p-4 rounded-sm bg-white">
                <p class="text-3xl font-bold text-stone-900">{{ hiringCompaniesCount }}</p>
                <p class="text-xs font-sans text-stone-500 mt-1">Hiring Employers</p>
              </div>
            </div>
            <NuxtLink
              to="/companies"
              class="block text-center py-2.5 border-2 border-stone-800 text-xs font-sans font-bold uppercase tracking-wider text-stone-900 hover:bg-stone-900 hover:text-white transition"
            >
              {{ secondaryButtonText || 'Organization Index' }} &rarr;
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
  heading_text: 'Enduring Careers Built on Craft',
  subheading_text:
    'Thoughtfully curated positions from respected organizations committed to long-term excellence.',
  button_text: 'Read Open Roles',
  secondary_button_text: 'View Organizations',
});

const { companyName } = usePortalNavigation();
const { activeJobsCount, hiringCompaniesCount } = usePortalPublicSummary();
</script>
