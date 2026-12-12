<template>
  <section class="py-20 bg-white" v-if="isVisible" :style="containerStyle">
    <div class="container mx-auto px-4">
      <div class="text-center max-w-2xl mx-auto mb-16">
        <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4" :style="headingStyle">
          {{ headingText }}
        </h2>
        <p class="text-lg text-gray-600" :style="subheadingStyle">
          {{ subheadingText }}
        </p>
      </div>

      <div class="grid grid-cols-2 md:grid-cols-4 gap-6 max-w-5xl mx-auto">
        <NuxtLink
          to="/jobs?industry=technology"
          class="bg-gray-50 border border-gray-100 rounded-2xl p-8 flex flex-col items-center justify-center text-center hover:shadow-md transition"
        >
          <div
            class="w-16 h-16 bg-primary-100 rounded-2xl flex items-center justify-center font-bold text-primary-600 text-2xl mb-4"
          >
            IT
          </div>
          <h4 class="font-bold text-gray-900 mb-1">Technology Teams</h4>
          <span class="text-sm text-gray-500">Browse Openings</span>
        </NuxtLink>

        <NuxtLink
          to="/jobs?industry=marketing"
          class="bg-gray-50 border border-gray-100 rounded-2xl p-8 flex flex-col items-center justify-center text-center hover:shadow-md transition"
        >
          <div
            class="w-16 h-16 bg-secondary-100 rounded-2xl flex items-center justify-center font-bold text-secondary-600 text-2xl mb-4"
          >
            MK
          </div>
          <h4 class="font-bold text-gray-900 mb-1">Growth & Marketing</h4>
          <span class="text-sm text-gray-500">Browse Openings</span>
        </NuxtLink>

        <NuxtLink
          to="/jobs?industry=healthcare"
          class="bg-gray-50 border border-gray-100 rounded-2xl p-8 flex flex-col items-center justify-center text-center hover:shadow-md transition"
        >
          <div
            class="w-16 h-16 bg-emerald-100 rounded-2xl flex items-center justify-center font-bold text-emerald-600 text-2xl mb-4"
          >
            HC
          </div>
          <h4 class="font-bold text-gray-900 mb-1">Healthcare Teams</h4>
          <span class="text-sm text-gray-500 font-medium">Browse Openings</span>
        </NuxtLink>

        <NuxtLink
          to="/jobs?industry=finance"
          class="bg-gray-50 border border-gray-100 rounded-2xl p-8 flex flex-col items-center justify-center text-center hover:shadow-md transition"
        >
          <div
            class="w-16 h-16 bg-amber-100 rounded-2xl flex items-center justify-center font-bold text-amber-600 text-2xl mb-4"
          >
            FN
          </div>
          <h4 class="font-bold text-gray-900 mb-1">Finance & Ops</h4>
          <span class="text-sm text-gray-500">Browse Openings</span>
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
  textColor,
  containerStyle,
  headingStyle,
  subheadingStyle,
  buttonStyle,
} = useComponentSettings('featured-companies', {
  heading_text: 'Featured Companies',
  subheading_text: 'Work with industry leaders who are actively hiring.',
  bg_color: '#ffffff',
  heading_color: '#111827',
  subheading_color: '#4b5563',
});

// Default theme featured companies
</script>
