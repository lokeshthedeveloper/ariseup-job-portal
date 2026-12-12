<template>
  <section
    class="bg-gradient-to-r from-primary-600 via-secondary-600 to-primary-700 py-20 text-white shadow-inner"
    v-if="isVisible"
    :style="containerStyle"
  >
    <div class="container mx-auto px-4 text-center max-w-4xl">
      <h2 class="text-4xl md:text-5xl font-bold mb-6 tracking-tight" :style="headingStyle">
        {{ headingText }}
      </h2>
      <p
        class="text-xl text-primary-100 mb-10 max-w-2xl mx-auto leading-relaxed"
        :style="subheadingStyle"
      >
        {{ subheadingText }}
      </p>
      <div class="flex flex-wrap justify-center gap-4">
        <NuxtLink
          to="/employee/register"
          class="bg-white text-primary-600 font-bold py-3.5 px-10 rounded-xl hover:bg-primary-50 transition transform hover:scale-[1.03] shadow-lg shadow-primary-900/20"
          :style="buttonStyle"
        >
          {{ buttonText }}
        </NuxtLink>
        <NuxtLink
          to="/jobs"
          class="bg-transparent border-2 border-white/80 text-white hover:border-white font-bold py-3.5 px-10 rounded-xl hover:bg-white/10 transition transform hover:scale-[1.03]"
        >
          Browse Jobs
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
  bg_color: '#9333ea',
  heading_color: '#ffffff',
  subheading_color: '#f3e8ff',
  button_bg_color: '#ffffff',
  button_text_color: '#581c87',
});

// Default theme CTA
</script>
