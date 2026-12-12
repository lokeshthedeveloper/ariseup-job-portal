<template>
  <section
    class="py-24 bg-slate-50 text-slate-900 border-b-4 border-primary-500"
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
          class="text-lg text-secondary-600 font-bold uppercase tracking-wide"
          :style="subheadingStyle"
        >
          {{ subheadingText }}
        </p>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 max-w-6xl mx-auto">
        <!-- Testimonial 1 -->
        <div
          class="border-4 border-primary-500 bg-white p-8 rounded-none shadow-[6px_6px_0px_0px_rgba(var(--color-secondary-500),1)] hover:shadow-none hover:translate-x-[6px] hover:translate-y-[6px] transition flex flex-col justify-between"
        >
          <div>
            <div class="flex items-center space-x-1 text-primary-500 mb-6">
              <svg v-for="i in 5" :key="i" class="w-6 h-6 fill-current" viewBox="0 0 20 20">
                <path
                  d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"
                />
              </svg>
            </div>
            <p
              class="text-slate-700 font-bold uppercase tracking-wider text-sm leading-relaxed italic mb-8"
              :style="subheadingStyle"
            >
              "This platform cut my search time in half. Applying took a single click, and I tracked
              every step transparently. High efficiency."
            </p>
          </div>
          <div class="flex items-center space-x-4 border-t-2 border-slate-100 pt-6">
            <div
              class="w-14 h-14 bg-secondary-500 border-2 border-primary-400 text-white font-black flex items-center justify-center text-xl shadow-[2px_2px_0px_0px_rgba(var(--color-primary-500),1)]"
            >
              JS
            </div>
            <div>
              <h4 class="font-black text-slate-900 uppercase">JANE SMITH</h4>
              <p
                class="text-xs text-secondary-600 font-bold uppercase tracking-wider"
                :style="subheadingStyle"
              >
                SOFTWARE ENGINEER
              </p>
            </div>
          </div>
        </div>

        <!-- Testimonial 2 -->
        <div
          class="border-4 border-primary-500 bg-white p-8 rounded-none shadow-[6px_6px_0px_0px_rgba(var(--color-secondary-500),1)] hover:shadow-none hover:translate-x-[6px] hover:translate-y-[6px] transition flex flex-col justify-between"
        >
          <div>
            <div class="flex items-center space-x-1 text-primary-500 mb-6">
              <svg v-for="i in 5" :key="i" class="w-6 h-6 fill-current" viewBox="0 0 20 20">
                <path
                  d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"
                />
              </svg>
            </div>
            <p
              class="text-slate-700 font-bold uppercase tracking-wider text-sm leading-relaxed italic mb-8"
              :style="subheadingStyle"
            >
              "Incredibly direct. We sourced and interviewed five candidates in two days. The
              profile quality is superior to standard boards."
            </p>
          </div>
          <div class="flex items-center space-x-4 border-t-2 border-slate-100 pt-6">
            <div
              class="w-14 h-14 bg-secondary-500 border-2 border-primary-400 text-white font-black flex items-center justify-center text-xl shadow-[2px_2px_0px_0px_rgba(var(--color-primary-500),1)]"
            >
              MD
            </div>
            <div>
              <h4 class="font-black text-slate-900 uppercase">MARCUS DAVIS</h4>
              <p
                class="text-xs text-secondary-600 font-bold uppercase tracking-wider"
                :style="subheadingStyle"
              >
                RECRUITMENT HEAD
              </p>
            </div>
          </div>
        </div>

        <!-- Testimonial 3 -->
        <div
          class="border-4 border-primary-500 bg-white p-8 rounded-none shadow-[6px_6px_0px_0px_rgba(var(--color-secondary-500),1)] hover:shadow-none hover:translate-x-[6px] hover:translate-y-[6px] transition flex flex-col justify-between"
        >
          <div>
            <div class="flex items-center space-x-1 text-primary-500 mb-6">
              <svg v-for="i in 5" :key="i" class="w-6 h-6 fill-current" viewBox="0 0 20 20">
                <path
                  d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"
                />
              </svg>
            </div>
            <p
              class="text-slate-700 font-bold uppercase tracking-wider text-sm leading-relaxed italic mb-8"
              :style="subheadingStyle"
            >
              "No spam, no ghosting. The companies are legitimate, and response rates are
              exceptionally high. Highly recommended."
            </p>
          </div>
          <div class="flex items-center space-x-4 border-t-2 border-slate-100 pt-6">
            <div
              class="w-14 h-14 bg-secondary-500 border-2 border-primary-400 text-white font-black flex items-center justify-center text-xl shadow-[2px_2px_0px_0px_rgba(var(--color-primary-500),1)]"
            >
              AL
            </div>
            <div>
              <h4 class="font-black text-slate-900 uppercase">ANNA LEE</h4>
              <p
                class="text-xs text-secondary-600 font-bold uppercase tracking-wider"
                :style="subheadingStyle"
              >
                CREATIVE LEADER
              </p>
            </div>
          </div>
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
} = useComponentSettings('testimonial', {
  heading_text: 'What Our Users Say',
  subheading_text: 'Discover how seekers and employers have found success using our platform.',
  bg_color: '#f1f5f9',
  heading_color: '#0f172a',
  subheading_color: '#334155',
});

// Bold theme testimonials
</script>
