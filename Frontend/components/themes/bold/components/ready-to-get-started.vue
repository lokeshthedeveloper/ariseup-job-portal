<template>
  <section class="bg-primary-500 text-slate-900 py-24 border-b-4 border-secondary-500 text-center relative overflow-hidden">
    <!-- Grid pattern for texture -->
    <div class="absolute inset-0 opacity-[0.08] pointer-events-none" style="background-image: radial-gradient(circle, #000 2px, transparent 2px); background-size: 20px 20px;"></div>

    <div class="container mx-auto px-4 relative z-10 max-w-4xl">
      <h2 class="text-5xl md:text-7xl font-black uppercase tracking-tighter mb-8 leading-none text-slate-900">
        READY TO CHOOSE YOUR <span class="text-secondary-600 underline decoration-8">FUTURE</span>?
      </h2>
      <p class="text-lg text-slate-800 font-bold uppercase tracking-wider mb-12 max-w-xl mx-auto leading-relaxed">
        Establish your profile now. Get seen by verified employers seeking raw talent.
      </p>
      <div class="flex flex-col sm:flex-row justify-center items-center gap-6">
        <NuxtLink
          to="/register"
          class="w-full sm:w-auto bg-secondary-500 text-white border-4 border-slate-900 font-black uppercase py-4 px-10 rounded-none hover:bg-slate-900 hover:text-white transition shadow-[4px_4px_0px_0px_rgba(15,23,42,1)] hover:shadow-none hover:translate-x-[4px] hover:translate-y-[4px]"
        >
          CREATE FREE ACCOUNT
        </NuxtLink>
        <NuxtLink
          to="/jobs"
          class="w-full sm:w-auto bg-white border-4 border-slate-900 text-slate-900 font-black uppercase py-4 px-10 rounded-none hover:bg-slate-900 hover:text-white transition shadow-[4px_4px_0px_0px_rgba(15,23,42,1)] hover:shadow-none hover:translate-x-[4px] hover:translate-y-[4px]"
        >
          BROWSE JOBS
        </NuxtLink>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
// Bold theme CTA
</script>
