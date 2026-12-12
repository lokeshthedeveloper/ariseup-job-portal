<template>
  <section
    class="py-20 bg-white font-serif border-b border-gray-100"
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

      <div class="grid grid-cols-1 md:grid-cols-3 gap-10 max-w-6xl mx-auto font-sans">
        <!-- Feature 1 -->
        <div
          class="bg-slate-50 border border-slate-100 rounded-2xl p-8 hover:shadow-lg hover:bg-white transition duration-300"
        >
          <div
            class="w-12 h-12 bg-primary-900/10 text-primary-900 rounded-lg flex items-center justify-center mb-6"
          >
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"
              />
            </svg>
          </div>
          <h3 class="text-lg font-bold text-slate-900 mb-3 uppercase tracking-wide">
            Vast Job Directory
          </h3>
          <p class="text-slate-600 leading-relaxed text-sm" :style="subheadingStyle">
            Access hundreds of exclusive and curated vacancies from verified local and global
            companies.
          </p>
        </div>

        <!-- Feature 2 -->
        <div
          class="bg-slate-50 border border-slate-100 rounded-2xl p-8 hover:shadow-lg hover:bg-white transition duration-300"
        >
          <div
            class="w-12 h-12 bg-primary-900/10 text-primary-900 rounded-lg flex items-center justify-center mb-6"
          >
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"
              />
            </svg>
          </div>
          <h3 class="text-lg font-bold text-slate-900 mb-3 uppercase tracking-wide">
            Streamlined Workflow
          </h3>
          <p class="text-slate-600 leading-relaxed text-sm" :style="subheadingStyle">
            Apply to relevant listings smoothly with a single template, keeping tabs on your
            applications easily.
          </p>
        </div>

        <!-- Feature 3 -->
        <div
          class="bg-slate-50 border border-slate-100 rounded-2xl p-8 hover:shadow-lg hover:bg-white transition duration-300"
        >
          <div
            class="w-12 h-12 bg-primary-900/10 text-primary-900 rounded-lg flex items-center justify-center mb-6"
          >
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
              />
            </svg>
          </div>
          <h3 class="text-lg font-bold text-slate-900 mb-3 uppercase tracking-wide">
            Vetted Corporate Base
          </h3>
          <p class="text-slate-600 leading-relaxed text-sm" :style="subheadingStyle">
            Our team confirms the credentials of each corporate account to ensure legitimacy and
            security.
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
  bg_color: '#ffffff',
  heading_color: '#1c1917',
  subheading_color: '#57534e',
});

// Classic theme why choose us
</script>
