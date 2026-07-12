<template>
  <section class="bg-black text-white py-24 border-b-4 border-white text-center relative overflow-hidden">
    <div class="container mx-auto px-4 relative z-10 max-w-4xl">
      <h2 class="text-5xl md:text-7xl font-black uppercase tracking-tighter mb-8 leading-none">
        READY TO CHOOSE YOUR <span class="text-orange-500 underline decoration-4">FUTURE</span>?
      </h2>
      <p class="text-lg text-gray-400 font-bold uppercase tracking-wider mb-12 max-w-xl mx-auto leading-relaxed">
        Establish your profile now. Get seen by verified employers seeking raw talent.
      </p>
      <div class="flex flex-col sm:flex-row justify-center items-center gap-6">
        <NuxtLink
          to="/register"
          class="w-full sm:w-auto bg-orange-500 text-black border-2 border-white font-black uppercase py-4 px-10 rounded-none hover:bg-white hover:text-black transition shadow-[4px_4px_0px_0px_rgba(255,255,255,1)] hover:shadow-none hover:translate-x-[4px] hover:translate-y-[4px]"
        >
          CREATE FREE ACCOUNT
        </NuxtLink>
        <NuxtLink
          to="/jobs"
          class="w-full sm:w-auto bg-transparent border-2 border-white text-white font-black uppercase py-4 px-10 rounded-none hover:bg-orange-500 hover:text-black transition shadow-[4px_4px_0px_0px_rgba(255,255,255,1)] hover:shadow-none hover:translate-x-[4px] hover:translate-y-[4px]"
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
