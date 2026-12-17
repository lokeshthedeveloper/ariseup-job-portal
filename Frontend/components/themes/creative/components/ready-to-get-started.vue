<template>
  <section
    v-if="isVisible"
    class="bg-white text-white relative overflow-hidden"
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
        class="bg-gradient-to-br from-primary-600 via-secondary-600 to-slate-900 rounded-[2.5rem] p-8 md:p-12 shadow-2xl grid grid-cols-1 lg:grid-cols-12 gap-8 items-center"
        :class="[cardVariantOverrideClass, cardFrameClass]"
        :style="cardSurfaceStyle"
      >
        <div
          class="lg:col-span-7 space-y-4"
          :class="alignment === 'center' ? 'text-center lg:col-span-12' : 'text-left'"
        >
          <span
            class="inline-block px-4 py-1 rounded-full bg-white/15 text-xs font-extrabold uppercase tracking-wider text-white"
          >
            Join the Studio Network
          </span>
          <h2 class="text-3xl md:text-5xl font-extrabold tracking-tight" :style="headingStyle">
            {{ headingText }}
          </h2>
          <p
            class="text-base md:text-lg text-white/85 leading-relaxed max-w-xl"
            :class="alignment === 'center' ? 'mx-auto' : ''"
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

const { activeSession } = usePortalNavigation();
const primaryCtaTo = computed(() =>
  activeSession.value.isLoggedIn ? activeSession.value.dashboardPath : '/employee/register',
);
const primaryCtaLabel = computed(() =>
  activeSession.value.isLoggedIn ? 'Open Studio' : buttonText.value,
);
</script>
