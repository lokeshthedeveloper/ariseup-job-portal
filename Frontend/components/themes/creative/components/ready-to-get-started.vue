<template>
  <section
    v-if="isVisible"
    class="bg-white text-slate-900 relative overflow-hidden"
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
        class="rounded-[2.5rem] p-8 md:p-12 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center"
        :class="[
          hasSurfaceOverride
            ? cardIsDark
              ? 'text-white'
              : 'text-slate-900'
            : 'bg-gradient-to-br from-primary-600 via-secondary-600 to-slate-900 text-white shadow-2xl',
          cardVariantOverrideClass,
          cardFrameClass,
        ]"
        :style="cardSurfaceStyle"
      >
        <div
          class="lg:col-span-7 space-y-4"
          :class="alignment === 'center' ? 'text-center lg:col-span-12' : 'text-left'"
        >
          <span
            class="inline-block px-4 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider"
            :class="
              cardIsDark
                ? 'bg-white/15 text-white'
                : 'bg-primary-50 border border-primary-200 text-primary-700'
            "
          >
            Join the Studio Network
          </span>
          <h2
            class="text-3xl md:text-5xl font-extrabold tracking-tight"
            :class="cardIsDark ? 'text-white' : 'text-slate-950'"
            :style="headingStyle"
          >
            {{ headingText }}
          </h2>
          <p
            class="text-base md:text-lg leading-relaxed max-w-xl"
            :class="[
              cardIsDark ? 'text-white/85' : 'text-slate-600',
              alignment === 'center' ? 'mx-auto' : '',
            ]"
            :style="subheadingStyle"
          >
            {{ subheadingText }}
          </p>
        </div>

        <!-- Floating Right Action Stack -->
        <div
          class="bg-white text-slate-900 rounded-3xl p-6 space-y-3 shadow-xl"
          :class="alignment === 'center' ? 'lg:col-span-6 lg:col-start-4' : 'lg:col-span-5'"
        >
          <NuxtLink
            :to="primaryCtaTo"
            class="w-full px-6 py-3.5 rounded-2xl bg-gradient-to-r from-primary-600 to-secondary-600 text-white font-extrabold text-sm flex items-center justify-between hover:opacity-95 transition shadow-md"
            :style="buttonStyle"
          >
            <span>{{ primaryCtaLabel }}</span>
            <span>&rarr;</span>
          </NuxtLink>
          <NuxtLink
            to="/jobs"
            class="w-full px-6 py-3.5 rounded-2xl bg-slate-100 hover:bg-primary-50 text-slate-900 font-bold text-sm flex items-center justify-between transition"
          >
            <span>{{ secondaryButtonText }}</span>
            <span>&rarr;</span>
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
import { getSectionSpacingClass } from '~/utils/themeTokens';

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
  alignment,
  spacing,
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
  heading_text: 'Turn Ambition Into Action',
  subheading_text:
    'Showcase your craft, follow interviews cleanly, and connect with hiring managers.',
  button_text: 'Get Started Free',
  secondary_button_text: 'Explore Roles',
});

const hasSurfaceOverride = computed(
  () =>
    cardLayout.value === 'open' ||
    Boolean(cardBgColor.value) ||
    Boolean(cardVariantOverrideClass.value),
);
const cardIsDark = computed(() => {
  if (cardLayout.value === 'open') return customBgIsDark.value;
  if (!hasSurfaceOverride.value) return true;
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
  activeSession.value.isLoggedIn ? 'Open Studio' : buttonText.value,
);
</script>
