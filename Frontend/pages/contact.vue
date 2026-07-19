<template>
  <NuxtLayout name="theme">
    <div class="py-16 bg-slate-50 min-h-[60vh]">
      <div class="container mx-auto px-4 max-w-3xl space-y-8">
        <div class="text-center space-y-3">
          <h1 class="text-4xl font-extrabold text-slate-900">Contact {{ company?.name || 'Support' }}</h1>
          <p class="text-lg text-slate-600">Have questions? We're here to help you every step of the way.</p>
        </div>

        <div class="bg-white p-8 rounded-2xl border border-slate-200 shadow-sm">
          <form @submit.prevent class="space-y-5">
            <div>
              <label class="block text-sm font-bold text-slate-700 mb-1">Your Name</label>
              <input type="text" placeholder="John Doe" class="w-full px-4 py-3 border border-slate-300 rounded-xl text-slate-900 focus:ring-2 focus:ring-indigo-600 focus:outline-none" />
            </div>
            <div>
              <label class="block text-sm font-bold text-slate-700 mb-1">Email Address</label>
              <input type="email" placeholder="john@example.com" class="w-full px-4 py-3 border border-slate-300 rounded-xl text-slate-900 focus:ring-2 focus:ring-indigo-600 focus:outline-none" />
            </div>
            <div>
              <label class="block text-sm font-bold text-slate-700 mb-1">Message</label>
              <textarea rows="4" placeholder="How can we assist you?" class="w-full px-4 py-3 border border-slate-300 rounded-xl text-slate-900 focus:ring-2 focus:ring-indigo-600 focus:outline-none"></textarea>
            </div>
            <button type="submit" class="w-full py-3 bg-indigo-600 text-white font-semibold rounded-xl hover:bg-indigo-700 transition-all shadow-md cursor-pointer">
              Send Message
            </button>
          </form>
        </div>
      </div>
    </div>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed } from "vue";
const { company } = useThemeConfig();

definePageMeta({
  layout: false,
});

useHead({
  title: computed(() => `Contact Us - ${company.value?.name || "Job Portal"}`),
});
</script>
