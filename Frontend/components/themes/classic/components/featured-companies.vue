<template>
  <section
    class="py-20 bg-slate-50 font-serif border-b border-gray-100"
    v-if="isVisible"
    :style="containerStyle"
  >
    <div class="container mx-auto px-6">
      <div class="text-center max-w-2xl mx-auto mb-16">
        <h2 class="text-3xl md:text-4xl font-bold text-slate-900 mb-4" :style="headingStyle">
          {{ headingText }}
        </h2>
        <p class="text-lg text-slate-500 font-sans" :style="subheadingStyle">
          {{ subheadingText }}
        </p>
      </div>

      <div class="grid grid-cols-2 md:grid-cols-4 gap-8 max-w-5xl mx-auto font-sans">
        <!-- Company 1 -->
        <div
          class="bg-white border border-slate-100 rounded-xl p-8 flex flex-col items-center justify-center text-center hover:shadow-lg transition"
        >
          <div
            class="w-16 h-16 bg-slate-100 rounded-full flex items-center justify-center font-bold text-primary-900 text-xl mb-4 border border-slate-200"
          >
            TS
          </div>
          <h4 class="font-bold text-slate-900 mb-1">Tech Solutions Inc.</h4>
          <span class="text-xs text-slate-500 font-medium">12 Openings</span>
        </div>

        <!-- Company 2 -->
        <div
          class="bg-white border border-slate-100 rounded-xl p-8 flex flex-col items-center justify-center text-center hover:shadow-lg transition"
        >
          <div
            class="w-16 h-16 bg-slate-100 rounded-full flex items-center justify-center font-bold text-primary-900 text-xl mb-4 border border-slate-200"
          >
            GM
          </div>
          <h4 class="font-bold text-slate-900 mb-1">Global Marketing</h4>
          <span class="text-xs text-slate-500 font-medium">8 Openings</span>
        </div>

        <!-- Company 3 -->
        <div
          class="bg-white border border-slate-100 rounded-xl p-8 flex flex-col items-center justify-center text-center hover:shadow-lg transition"
        >
          <div
            class="w-16 h-16 bg-slate-100 rounded-full flex items-center justify-center font-bold text-primary-900 text-xl mb-4 border border-slate-200"
          >
            HP
          </div>
          <h4 class="font-bold text-slate-900 mb-1">HealthCare Plus</h4>
          <span class="text-xs text-slate-500 font-medium">15 Openings</span>
        </div>

        <!-- Company 4 -->
        <div
          class="bg-white border border-slate-100 rounded-xl p-8 flex flex-col items-center justify-center text-center hover:shadow-lg transition"
        >
          <div
            class="w-16 h-16 bg-slate-100 rounded-full flex items-center justify-center font-bold text-primary-900 text-xl mb-4 border border-slate-200"
          >
            FN
          </div>
          <h4 class="font-bold text-slate-900 mb-1">Finance Network</h4>
          <span class="text-xs text-slate-500 font-medium">5 Openings</span>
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
} = useComponentSettings('featured-companies', {
  heading_text: 'Featured Companies',
  subheading_text: 'Work with industry leaders who are actively hiring.',
  bg_color: '#ffffff',
  heading_color: '#1c1917',
  subheading_color: '#57534e',
});

// Classic theme featured companies
</script>
