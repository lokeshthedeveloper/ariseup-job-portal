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

      <div class="grid grid-cols-2 md:grid-cols-4 gap-6 max-w-5xl mx-auto">
        <NuxtLink
          to="/jobs?industry=technology"
          class="bg-slate-800/80 border border-slate-700 rounded-2xl p-8 flex flex-col items-center justify-center text-center hover:border-indigo-500/50 transition"
        >
          <div
            class="w-16 h-16 bg-indigo-500/20 rounded-2xl flex items-center justify-center font-bold text-indigo-300 text-2xl mb-4"
          >
            IT
          </div>
          <h4 class="font-bold text-white mb-1">Technology Teams</h4>
          <span class="text-sm text-slate-400">Browse Openings</span>
        </NuxtLink>

        <NuxtLink
          to="/jobs?industry=marketing"
          class="bg-slate-800/80 border border-slate-700 rounded-2xl p-8 flex flex-col items-center justify-center text-center hover:border-indigo-500/50 transition"
        >
          <div
            class="w-16 h-16 bg-indigo-500/20 rounded-2xl flex items-center justify-center font-bold text-indigo-300 text-2xl mb-4"
          >
            MK
          </div>
          <h4 class="font-bold text-white mb-1">Growth & Marketing</h4>
          <span class="text-sm text-slate-400">Browse Openings</span>
        </NuxtLink>

        <NuxtLink
          to="/jobs?industry=healthcare"
          class="bg-slate-800/80 border border-slate-700 rounded-2xl p-8 flex flex-col items-center justify-center text-center hover:border-emerald-500/50 transition"
        >
          <div
            class="w-16 h-16 bg-emerald-500/20 rounded-2xl flex items-center justify-center font-bold text-emerald-300 text-2xl mb-4"
          >
            HC
          </div>
          <h4 class="font-bold text-white mb-1">Healthcare Teams</h4>
          <span class="text-sm text-slate-400">Browse Openings</span>
        </NuxtLink>

        <NuxtLink
          to="/jobs?industry=finance"
          class="bg-slate-800/80 border border-slate-700 rounded-2xl p-8 flex flex-col items-center justify-center text-center hover:border-amber-500/50 transition"
        >
          <div
            class="w-16 h-16 bg-amber-500/20 rounded-2xl flex items-center justify-center font-bold text-amber-300 text-2xl mb-4"
          >
            FN
          </div>
          <h4 class="font-bold text-white mb-1">Finance & Ops</h4>
          <span class="text-sm text-slate-400">Browse Openings</span>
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
  bg_color: '#0f172a',
  heading_color: '#ffffff',
  subheading_color: '#94a3b8',
});

// Default theme featured companies
</script>
