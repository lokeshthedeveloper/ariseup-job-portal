<template>
  <section
    class="py-24 bg-gradient-to-br from-primary-50 to-secondary-50 text-slate-900 border-b-4 border-primary-500"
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
          class="text-lg text-secondary-800/80 font-bold uppercase tracking-wide"
          :style="subheadingStyle"
        >
          {{ subheadingText }}
        </p>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-6 max-w-6xl mx-auto">
        <!-- Company 1 -->
        <div
          class="border-4 border-slate-900 bg-white p-8 rounded-none shadow-[6px_6px_0px_0px_rgba(var(--color-secondary-500),1)] hover:shadow-none hover:translate-x-[6px] hover:translate-y-[6px] transition duration-200 flex flex-col items-center justify-center text-center"
        >
          <div
            class="w-16 h-16 bg-primary-50 border-4 border-slate-900 font-black text-primary-700 flex items-center justify-center text-2xl mb-6 shadow-[3px_3px_0px_0px_rgba(var(--color-secondary-500),1)]"
          >
            TS
          </div>
          <h4 class="font-black text-xl uppercase mb-2 text-slate-900">TECH SOLUTIONS</h4>
          <span
            class="px-4 py-1 bg-secondary-500 border-4 border-slate-900 text-white text-xs font-black uppercase tracking-wider shadow-[2px_2px_0px_0px_rgba(var(--color-primary-500),1)]"
            >12 OPEN ROLES</span
          >
        </div>

        <!-- Company 2 -->
        <div
          class="border-4 border-slate-900 bg-white p-8 rounded-none shadow-[6px_6px_0px_0px_rgba(var(--color-secondary-500),1)] hover:shadow-none hover:translate-x-[6px] hover:translate-y-[6px] transition duration-200 flex flex-col items-center justify-center text-center"
        >
          <div
            class="w-16 h-16 bg-primary-50 border-4 border-slate-900 font-black text-primary-700 flex items-center justify-center text-2xl mb-6 shadow-[3px_3px_0px_0px_rgba(var(--color-secondary-500),1)]"
          >
            GM
          </div>
          <h4 class="font-black text-xl uppercase mb-2 text-slate-900">GLOBAL MARKETING</h4>
          <span
            class="px-4 py-1 bg-secondary-500 border-4 border-slate-900 text-white text-xs font-black uppercase tracking-wider shadow-[2px_2px_0px_0px_rgba(var(--color-primary-500),1)]"
            >8 OPEN ROLES</span
          >
        </div>

        <!-- Company 3 -->
        <div
          class="border-4 border-slate-900 bg-white p-8 rounded-none shadow-[6px_6px_0px_0px_rgba(var(--color-secondary-500),1)] hover:shadow-none hover:translate-x-[6px] hover:translate-y-[6px] transition duration-200 flex flex-col items-center justify-center text-center"
        >
          <div
            class="w-16 h-16 bg-primary-50 border-4 border-slate-900 font-black text-primary-700 flex items-center justify-center text-2xl mb-6 shadow-[3px_3px_0px_0px_rgba(var(--color-secondary-500),1)]"
          >
            HP
          </div>
          <h4 class="font-black text-xl uppercase mb-2 text-slate-900">HEALTHCARE PLUS</h4>
          <span
            class="px-4 py-1 bg-secondary-500 border-4 border-slate-900 text-white text-xs font-black uppercase tracking-wider shadow-[2px_2px_0px_0px_rgba(var(--color-primary-500),1)]"
            >15 OPEN ROLES</span
          >
        </div>

        <!-- Company 4 -->
        <div
          class="border-4 border-slate-900 bg-white p-8 rounded-none shadow-[6px_6px_0px_0px_rgba(var(--color-secondary-500),1)] hover:shadow-none hover:translate-x-[6px] hover:translate-y-[6px] transition duration-200 flex flex-col items-center justify-center text-center"
        >
          <div
            class="w-16 h-16 bg-primary-50 border-4 border-slate-900 font-black text-primary-700 flex items-center justify-center text-2xl mb-6 shadow-[3px_3px_0px_0px_rgba(var(--color-secondary-500),1)]"
          >
            FN
          </div>
          <h4 class="font-black text-xl uppercase mb-2 text-slate-900">FINANCE NET</h4>
          <span
            class="px-4 py-1 bg-secondary-500 border-4 border-slate-900 text-white text-xs font-black uppercase tracking-wider shadow-[2px_2px_0px_0px_rgba(var(--color-primary-500),1)]"
            >5 OPEN ROLES</span
          >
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
  heading_color: '#0f172a',
  subheading_color: '#334155',
});

// Bold theme featured companies
</script>
