<template>
  <section class="bg-primary-900 py-24 text-white font-serif border-t border-primary-950">
    <div class="container mx-auto px-6 text-center max-w-4xl">
      <h2 class="text-4xl md:text-5xl font-bold mb-6">
        Ready to Elevate Your Career?
      </h2>
      <p class="text-lg text-primary-100 mb-10 max-w-2xl mx-auto font-sans leading-relaxed">
        Establish your professional profile today. Connect with top-tier organizations seeking exceptional talent like yours.
      </p>
      <div class="flex flex-col sm:flex-row justify-center items-center gap-5 font-sans">
        <NuxtLink
          to="/register"
          class="w-full sm:w-auto bg-white text-primary-900 font-semibold py-4 px-10 rounded-lg hover:bg-slate-50 transition shadow-lg"
        >
          Create Candidate Profile
        </NuxtLink>
        <NuxtLink
          to="/jobs"
          class="w-full sm:w-auto bg-transparent border border-white/60 text-white font-semibold py-4 px-10 rounded-lg hover:bg-white/10 transition"
        >
          Browse Opportunities
        </NuxtLink>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
// Classic theme CTA
</script>
