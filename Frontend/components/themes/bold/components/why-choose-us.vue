<template>
  <section
    class="py-24 bg-gradient-to-br from-primary-50 to-secondary-50 text-slate-900 border-b-4 border-primary-500"
    v-if="isVisible"
    :style="containerStyle"
  >
    <div class="container mx-auto px-4">
      <div class="text-center max-w-2xl mx-auto mb-20">
        <h2
          class="text-4xl md:text-5xl font-black uppercase tracking-wider mb-4 text-primary-950"
          :style="headingStyle"
        >
          {{ headingText }}
        </h2>
        <p
          class="text-lg text-secondary-800/80 font-bold uppercase tracking-wide"
          :style="subheadingStyle"
        >
          {{ subheadingText }}
        </p>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-8 max-w-6xl mx-auto">
        <!-- Card 1 -->
        <div
          class="border-4 border-slate-900 bg-white p-8 rounded-none shadow-[6px_6px_0px_0px_rgba(var(--color-secondary-500),1)] hover:shadow-none hover:translate-x-[6px] hover:translate-y-[6px] transition duration-200"
        >
          <div
            class="w-16 h-16 bg-primary-50 text-primary-700 border-4 border-slate-900 rounded-none flex items-center justify-center mb-8 font-black text-2xl shadow-[3px_3px_0px_0px_rgba(var(--color-secondary-500),1)]"
          >
            01
          </div>
          <h3 class="text-2xl font-black uppercase tracking-wider mb-4 text-slate-900">
            THOUSANDS OF JOBS
          </h3>
          <p class="text-slate-600 font-medium leading-relaxed" :style="subheadingStyle">
            Gain immediate access to verified listings from premium global employers. Updated every
            single day.
          </p>
        </div>

        <!-- Card 2 -->
        <div
          class="border-4 border-slate-900 bg-white p-8 rounded-none shadow-[6px_6px_0px_0px_rgba(var(--color-secondary-500),1)] hover:shadow-none hover:translate-x-[6px] hover:translate-y-[6px] transition duration-200"
        >
          <div
            class="w-16 h-16 bg-primary-50 text-primary-700 border-4 border-slate-900 rounded-none flex items-center justify-center mb-8 font-black text-2xl shadow-[3px_3px_0px_0px_rgba(var(--color-secondary-500),1)]"
          >
            02
          </div>
          <h3 class="text-2xl font-black uppercase tracking-wider mb-4 text-slate-900">
            EASY APPLICATION
          </h3>
          <p class="text-slate-600 font-medium leading-relaxed" :style="subheadingStyle">
            Skip complex login screens. Apply with your verified profile credentials instantly.
          </p>
        </div>

        <!-- Card 3 -->
        <div
          class="border-4 border-slate-900 bg-white p-8 rounded-none shadow-[6px_6px_0px_0px_rgba(var(--color-secondary-500),1)] hover:shadow-none hover:translate-x-[6px] hover:translate-y-[6px] transition duration-200"
        >
          <div
            class="w-16 h-16 bg-primary-50 text-primary-700 border-4 border-slate-900 rounded-none flex items-center justify-center mb-8 font-black text-2xl shadow-[3px_3px_0px_0px_rgba(var(--color-secondary-500),1)]"
          >
            03
          </div>
          <h3 class="text-2xl font-black uppercase tracking-wider mb-4 text-slate-900">
            VERIFIED COMPANIES
          </h3>
          <p class="text-slate-600 font-medium leading-relaxed" :style="subheadingStyle">
            We vet each employer profile rigorously to defend you against fraud or ghost positions.
          </p>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { useComponentSettings } from '~/composables/useComponentSettings';

const {
  isVisible,
  headingText,
  subheadingText,
  textColor,
  containerStyle,
  headingStyle,
  subheadingStyle,
  buttonStyle,
} = useComponentSettings('why-choose-us', {
  heading_text: 'Why Choose Us?',
  subheading_text: 'We provide a simplified, transparent, and direct job searching experience.',
  bg_color: '#f8fafc',
  heading_color: '#0f172a',
  subheading_color: '#334155',
});

// Bold theme why choose us
</script>
