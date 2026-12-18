<template>
  <section
    v-if="isVisible"
    class="bg-white text-slate-800 relative overflow-hidden"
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
      <div
        class="max-w-4xl mx-auto rounded-[2.5rem] p-8 md:p-14 text-center space-y-6"
        :class="[
          hasSurfaceOverride
            ? cardIsDark
              ? 'text-white'
              : 'text-slate-800'
            : 'bg-gradient-to-br from-sky-50 via-white to-rose-50/70 border border-sky-100 shadow-xs',
          cardVariantOverrideClass,
          cardFrameClass,
        ]"
        :style="cardSurfaceStyle"
      >
        <div class="inline-flex flex-wrap items-center justify-center gap-2">
          <span
            class="px-3.5 py-1 rounded-full text-xs font-semibold"
            :class="
              cardIsDark
                ? 'bg-white/15 border border-white/20 text-white'
                : 'bg-white border border-sky-100 text-primary-600'
            "
          >
            For Candidates
          </span>
          <span
            class="px-3.5 py-1 rounded-full text-xs font-semibold"
            :class="
              cardIsDark
                ? 'bg-white/15 border border-white/20 text-white'
                : 'bg-white border border-rose-100 text-slate-600'
            "
          >
            For Employers
          </span>
        </div>

        <h2
          class="text-3xl md:text-4xl font-semibold max-w-xl mx-auto"
          :class="cardIsDark ? 'text-white' : 'text-slate-800'"
          :style="headingStyle"
        >
          {{ headingText }}
        </h2>
        <p
          class="text-base max-w-xl mx-auto leading-relaxed"
          :class="cardIsDark ? 'text-white/80' : 'text-slate-500'"
          :style="subheadingStyle"
        >
          {{ subheadingText }}
        </p>

        <div class="flex flex-wrap justify-center gap-3 pt-2">
          <NuxtLink
            :to="primaryCtaTo"
            class="px-7 py-3 text-sm"
            :class="getButtonVariantClass(buttonStyleVariant || 'pill', 'light-theme')"
            :style="buttonStyle"
          >
            {{ primaryCtaLabel }}
          </NuxtLink>
          <NuxtLink
            to="/jobs"
            class="px-7 py-3 rounded-full bg-white border border-slate-200 text-slate-700 hover:border-primary-300 text-sm font-medium transition"
          >
            {{ secondaryButtonText }}
          </NuxtLink>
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
  cardLayout,
  cardBgColor,
  cardBgIsDark,
  customBgIsDark,
  cardSurfaceStyle,
  cardFrameClass,
  cardVariantOverrideClass,
} = useComponentSettings('ready-to-get-started', {
  heading_text: 'Ready When You Are',
  subheading_text: 'Set up your saved profile or invite your hiring team in minutes.',
  button_text: 'Join Now',
  secondary_button_text: 'Browse Roles',
});

const hasSurfaceOverride = computed(
  () =>
    cardLayout.value === 'open' ||
    Boolean(cardBgColor.value) ||
    Boolean(cardVariantOverrideClass.value),
);
const cardIsDark = computed(() => {
  if (cardLayout.value === 'open') return customBgIsDark.value;
  if (!hasSurfaceOverride.value) return false;
  if (cardBgIsDark.value !== null) return cardBgIsDark.value;
  return (
    cardVariantOverrideClass.value.includes('bg-slate-9') ||
    cardVariantOverrideClass.value.includes('bg-zinc-9')
  );
});

const { activeSession } = usePortalNavigation();
const primaryCtaTo = computed(() =>
  activeSession.value.isLoggedIn ? activeSession.value.dashboardPath : '/employee/register',
);
const primaryCtaLabel = computed(() =>
  activeSession.value.isLoggedIn ? 'Go to Dashboard' : buttonText.value,
);
</script>
