<template>
  <section
    class="py-20 bg-slate-950 border-t border-b border-slate-800"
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

      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8 max-w-6xl mx-auto">
        <!-- Testimonial 1 -->
        <div
          class="bg-slate-900 p-8 rounded-2xl border border-slate-800 flex flex-col justify-between"
        >
          <div>
            <div class="flex items-center space-x-1 text-amber-400 mb-4">
              <svg v-for="i in 5" :key="i" class="w-5 h-5 fill-current" viewBox="0 0 20 20">
                <path
                  d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"
                />
              </svg>
            </div>
            <p class="text-slate-300 leading-relaxed italic mb-6" :style="subheadingStyle">
              "This platform completely simplified my search. Submitting my structured profile and
              tracking each application stage kept every interview organized."
            </p>
          </div>
          <div class="flex items-center space-x-4 border-t border-slate-800 pt-6">
            <div
              class="w-12 h-12 bg-indigo-500/20 rounded-full flex items-center justify-center font-bold text-indigo-300 text-lg"
            >
              JS
            </div>
            <div>
              <h4 class="font-bold text-white">Jane Smith</h4>
              <p class="text-sm text-slate-400" :style="subheadingStyle">Software Engineer</p>
            </div>
          </div>
        </div>

        <!-- Testimonial 2 -->
        <div
          class="bg-slate-900 p-8 rounded-2xl border border-slate-800 flex flex-col justify-between"
        >
          <div>
            <div class="flex items-center space-x-1 text-amber-400 mb-4">
              <svg v-for="i in 5" :key="i" class="w-5 h-5 fill-current" viewBox="0 0 20 20">
                <path
                  d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"
                />
              </svg>
            </div>
            <p class="text-slate-300 leading-relaxed italic mb-6" :style="subheadingStyle">
              "Our recruiting team streamlined screening and scheduling from day one. The candidate
              experience and pipeline visibility are superb."
            </p>
          </div>
          <div class="flex items-center space-x-4 border-t border-slate-800 pt-6">
            <div
              class="w-12 h-12 bg-indigo-500/20 rounded-full flex items-center justify-center font-bold text-indigo-300 text-lg"
            >
              MD
            </div>
            <div>
              <h4 class="font-bold text-white">Marcus Davis</h4>
              <p class="text-sm text-slate-400" :style="subheadingStyle">HR Director</p>
            </div>
          </div>
        </div>

        <!-- Testimonial 3 -->
        <div
          class="bg-slate-900 p-8 rounded-2xl border border-slate-800 flex flex-col justify-between"
        >
          <div>
            <div class="flex items-center space-x-1 text-amber-400 mb-4">
              <svg v-for="i in 5" :key="i" class="w-5 h-5 fill-current" viewBox="0 0 20 20">
                <path
                  d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"
                />
              </svg>
            </div>
            <p class="text-slate-300 leading-relaxed italic mb-6" :style="subheadingStyle">
              "Finding verified remote marketing roles was effortless with clean filtering and
              instant profile updates."
            </p>
          </div>
          <div class="flex items-center space-x-4 border-t border-slate-800 pt-6">
            <div
              class="w-12 h-12 bg-emerald-500/20 rounded-full flex items-center justify-center font-bold text-emerald-300 text-lg"
            >
              AL
            </div>
            <div>
              <h4 class="font-bold text-white">Anna Lee</h4>
              <p class="text-sm text-slate-400" :style="subheadingStyle">Marketing Strategist</p>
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
  bg_color: '#0f172a',
  heading_color: '#ffffff',
  subheading_color: '#94a3b8',
});

// Default theme testimonials
</script>
