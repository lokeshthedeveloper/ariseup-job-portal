<template>
  <section
    v-if="isVisible"
    class="bg-amber-50/40 text-slate-950 border-b-4 border-slate-950"
    :class="[getSectionSpacingClass(spacing), sectionFrameClass]"
    :style="containerStyle"
  >
    <div
      :class="[containerClass, formLayout === 'wide' && !contentWidth ? 'section-width-wide' : '']"
    >
      <div
        v-if="formLayout === 'centered' || mediaPosition === 'none'"
        class="max-w-xl mx-auto space-y-6"
      >
        <div class="space-y-2">
          <h1 class="text-3xl font-black uppercase text-slate-950" :style="headingStyle">
            {{ headingText || title }}
          </h1>
          <p class="text-sm font-medium text-slate-700" :style="subheadingStyle">
            {{ subheadingText || subtitle }}
          </p>
        </div>
        <div
          class="bg-white border-4 border-slate-950 p-6 md:p-8 shadow-[8px_8px_0px_0px_rgba(15,23,42,1)]"
          :class="[cardVariantOverrideClass, cardFrameClass]"
          :style="cardSurfaceStyle"
        >
          <slot />
        </div>
      </div>

      <div v-else class="grid gap-10 lg:grid-cols-12 items-start">
        <div
          class="lg:col-span-5 space-y-5 lg:sticky lg:top-24"
          :class="mediaPosition === 'left' ? 'lg:order-2' : ''"
        >
          <span
            class="inline-block bg-slate-950 text-white px-3 py-1 text-xs font-black uppercase tracking-widest"
          >
            SIGN UP
          </span>
          <h1
            class="text-4xl font-black uppercase tracking-tight text-slate-950"
            :style="headingStyle"
          >
            {{ headingText || title }}
          </h1>
          <p class="text-base font-medium text-slate-800" :style="subheadingStyle">
            {{ subheadingText || subtitle }}
          </p>
          <SectionMediaSlot
            v-if="sectionImageUrl"
            variant="auth"
            :src="sectionImageUrl"
            :size="sectionImageSize"
            :alt="company?.name || 'Candidate Portal'"
          />
          <div
            class="bg-amber-300 border-4 border-slate-950 p-5 shadow-[4px_4px_0px_0px_rgba(15,23,42,1)]"
          >
            <p class="text-xs font-black uppercase">PORTAL</p>
            <p class="mt-1 text-xl font-black uppercase text-slate-950">
              {{ company?.name || 'Your Portal' }}
            </p>
          </div>
        </div>

        <div
          class="lg:col-span-7 flex justify-center"
          :class="mediaPosition === 'left' ? 'lg:order-1' : ''"
        >
          <div
            class="w-full bg-white border-4 border-slate-950 p-6 md:p-8 shadow-[8px_8px_0px_0px_rgb(var(--color-primary-600))]"
            :class="[
              cardWidth ? '' : formLayout === 'wide' ? 'max-w-2xl' : 'max-w-xl',
              cardVariantOverrideClass,
              cardFrameClass,
            ]"
            :style="cardSurfaceStyle"
          >
            <slot />
          </div>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { getSectionSpacingClass } from '~/utils/themeTokens';
import SectionMediaSlot from '~/components/website/shared/SectionMediaSlot.vue';
const {
  isVisible,
  headingText,
  subheadingText,
  containerStyle,
  contentWidth,
  containerClass,
  sectionFrameClass,
  headingStyle,
  subheadingStyle,
  formLayout,
  mediaPosition,
  spacing,
  sectionImageUrl,
  sectionImageSize,
  cardWidth,
  cardSurfaceStyle,
  cardFrameClass,
  cardVariantOverrideClass,
} = useComponentSettings('employee-registration', {
  heading_text: 'Build Your Profile',
  subheading_text: 'Apply straight to verified employers.',
});

defineProps<{
  company?: { name?: string | null } | null;
  title: string;
  subtitle: string;
}>();
</script>
