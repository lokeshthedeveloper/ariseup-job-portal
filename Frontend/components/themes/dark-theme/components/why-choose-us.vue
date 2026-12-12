<template>
  <section
    class="py-20 bg-slate-900 border-b border-slate-800"
    v-if="isVisible"
    :style="containerStyle"
  >
    <div class="container mx-auto px-4">
      <div class="text-center max-w-2xl mx-auto mb-16">
        <h2 class="text-3xl md:text-4xl font-bold text-white mb-4" :style="headingStyle">
          {{ headingText }}
        </h2>
        <p class="text-lg text-slate-300" :style="subheadingStyle">
          {{ subheadingText }}
        </p>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-8 max-w-6xl mx-auto">
        <!-- Feature 1 -->
        <div
          class="border border-slate-800 rounded-2xl p-8 hover:shadow-xl transition duration-300 bg-slate-800/70 group hover:border-indigo-500/50"
        >
          <div
            class="w-14 h-14 bg-indigo-500/15 text-indigo-400 rounded-xl flex items-center justify-center mb-6 group-hover:bg-primary-600 group-hover:text-white transition duration-300"
          >
            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"
              />
            </svg>
          </div>
          <h3 class="text-xl font-bold text-white mb-3">Verified Open Roles</h3>
          <p class="text-slate-300 leading-relaxed" :style="subheadingStyle">
            Access curated roles from hiring teams with clear compensation ranges and transparent
            timelines.
          </p>
        </div>

        <!-- Feature 2 -->
        <div
          class="border border-slate-800 rounded-2xl p-8 hover:shadow-xl transition duration-300 bg-slate-800/70 group hover:border-indigo-500/50"
        >
          <div
            class="w-14 h-14 bg-indigo-500/15 text-indigo-400 rounded-xl flex items-center justify-center mb-6 group-hover:bg-primary-600 group-hover:text-white transition duration-300"
          >
            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"
              />
            </svg>
          </div>
          <h3 class="text-xl font-bold text-white mb-3">Easy Application</h3>
          <p class="text-slate-300 leading-relaxed" :style="subheadingStyle">
            Apply to multiple positions in moments using your structured candidate profile and
            uploaded resume.
          </p>
        </div>

        <!-- Feature 3 -->
        <div
          class="border border-slate-800 rounded-2xl p-8 hover:shadow-xl transition duration-300 bg-slate-800/70 group hover:border-emerald-500/50"
        >
          <div
            class="w-14 h-14 bg-emerald-500/15 text-emerald-400 rounded-xl flex items-center justify-center mb-6 group-hover:bg-emerald-600 group-hover:text-white transition duration-300"
          >
            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
              />
            </svg>
          </div>
          <h3 class="text-xl font-bold text-white mb-3">Trusted Hiring Partners</h3>
          <p class="text-slate-300 leading-relaxed" :style="subheadingStyle">
            Every employer account goes through workspace verification to keep opportunities
            legitimate.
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
  bg_color: '#0f172a',
  heading_color: '#ffffff',
  subheading_color: '#94a3b8',
});

// Default theme why choose us
</script>
