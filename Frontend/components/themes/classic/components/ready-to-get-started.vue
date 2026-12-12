<template>
  <section
    class="bg-primary-900 py-24 text-white font-serif border-t border-primary-950"
    v-if="isVisible"
    :style="containerStyle"
  >
    <div class="container mx-auto px-6 text-center max-w-4xl">
      <h2 class="text-4xl md:text-5xl font-bold mb-6" :style="headingStyle">
        {{ headingText }}
      </h2>
      <p
        class="text-lg text-primary-100 mb-10 max-w-2xl mx-auto font-sans leading-relaxed"
        :style="subheadingStyle"
      >
        {{ subheadingText }}
      </p>
      <div class="flex flex-col sm:flex-row justify-center items-center gap-5 font-sans">
        <NuxtLink
          to="/employee/register"
          class="w-full sm:w-auto bg-white text-primary-900 font-semibold py-4 px-10 rounded-lg hover:bg-slate-50 transition shadow-lg"
          :style="buttonStyle"
        >
          {{ buttonText }}
        </NuxtLink>
        <NuxtLink
          to="/jobs"
          class="w-full sm:w-auto bg-transparent border border-white/60 text-white font-semibold py-4 px-10 rounded-lg hover:bg-white/10 transition"
        >
          Browse Opportunities
        </NuxtLink>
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
  buttonText,
  textColor,
  containerStyle,
  headingStyle,
  subheadingStyle,
  buttonStyle,
} = useComponentSettings('ready-to-get-started', {
  heading_text: 'Ready to Get Started?',
  subheading_text: 'Join thousands of professionals and top employers.',
  button_text: 'Create Free Account',
  bg_color: '#b45309',
  heading_color: '#ffffff',
  subheading_color: '#fef3c7',
  button_bg_color: '#ffffff',
  button_text_color: '#78350f',
});

// Classic theme CTA
</script>
