<template>
  <section
    class="py-20 bg-slate-50 border-t border-b border-gray-100 font-serif"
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

      <div
        class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-10 max-w-6xl mx-auto font-sans"
      >
        <!-- Testimonial 1 -->
        <div
          class="bg-white p-8 rounded-2xl shadow-md border border-slate-100 flex flex-col justify-between"
        >
          <div>
            <div class="flex items-center space-x-1 text-amber-500 mb-6">
              <svg v-for="i in 5" :key="i" class="w-5 h-5 fill-current" viewBox="0 0 20 20">
                <path
                  d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"
                />
              </svg>
            </div>
            <p class="text-slate-700 leading-relaxed italic mb-8" :style="subheadingStyle">
              "The platform’s sophisticated interface and verified job listings enabled me to secure
              a senior engineering role within three weeks of joining."
            </p>
          </div>
          <div class="flex items-center space-x-4 border-t border-slate-100 pt-6">
            <div
              class="w-12 h-12 bg-primary-50 rounded-full flex items-center justify-center font-bold text-primary-900 text-lg border border-primary-100"
            >
              JS
            </div>
            <div>
              <h4 class="font-bold text-slate-900">Jane Smith</h4>
              <p class="text-sm text-slate-500" :style="subheadingStyle">Software Engineer</p>
            </div>
          </div>
        </div>

        <!-- Testimonial 2 -->
        <div
          class="bg-white p-8 rounded-2xl shadow-md border border-slate-100 flex flex-col justify-between"
        >
          <div>
            <div class="flex items-center space-x-1 text-amber-500 mb-6">
              <svg v-for="i in 5" :key="i" class="w-5 h-5 fill-current" viewBox="0 0 20 20">
                <path
                  d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"
                />
              </svg>
            </div>
            <p class="text-slate-700 leading-relaxed italic mb-8" :style="subheadingStyle">
              "As a hiring director, I value quality over quantity. The applicant tracking
              capabilities here allowed us to efficiently source high-caliber candidates."
            </p>
          </div>
          <div class="flex items-center space-x-4 border-t border-slate-100 pt-6">
            <div
              class="w-12 h-12 bg-primary-50 rounded-full flex items-center justify-center font-bold text-primary-900 text-lg border border-primary-100"
            >
              MD
            </div>
            <div>
              <h4 class="font-bold text-slate-900">Marcus Davis</h4>
              <p class="text-sm text-slate-500" :style="subheadingStyle">
                Director of Human Resources
              </p>
            </div>
          </div>
        </div>

        <!-- Testimonial 3 -->
        <div
          class="bg-white p-8 rounded-2xl shadow-md border border-slate-100 flex flex-col justify-between"
        >
          <div>
            <div class="flex items-center space-x-1 text-amber-500 mb-6">
              <svg v-for="i in 5" :key="i" class="w-5 h-5 fill-current" viewBox="0 0 20 20">
                <path
                  d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"
                />
              </svg>
            </div>
            <p class="text-slate-700 leading-relaxed italic mb-8" :style="subheadingStyle">
              "Transitioning to a remote career felt daunting, but this network provided access to
              premium roles. It’s an invaluable resource for professionals."
            </p>
          </div>
          <div class="flex items-center space-x-4 border-t border-slate-100 pt-6">
            <div
              class="w-12 h-12 bg-primary-50 rounded-full flex items-center justify-center font-bold text-primary-900 text-lg border border-primary-100"
            >
              AL
            </div>
            <div>
              <h4 class="font-bold text-slate-900">Anna Lee</h4>
              <p class="text-sm text-slate-500" :style="subheadingStyle">Marketing Executive</p>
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
  bg_color: '#fafaf9',
  heading_color: '#1c1917',
  subheading_color: '#57534e',
});

// Classic theme testimonials
</script>
