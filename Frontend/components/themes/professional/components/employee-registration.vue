<template>
  <section class="bg-[#f4f1ea]">
    <div class="mx-auto grid min-h-[calc(100vh-8rem)] max-w-7xl gap-10 px-6 py-14 lg:grid-cols-[0.95fr_1.05fr] lg:px-10">
      <div class="rounded-[2.25rem] bg-[#17324d] p-8 text-white shadow-2xl shadow-[#17324d]/20">
        <p class="text-xs uppercase tracking-[0.34em] text-[#d7e5f2]">Curated Access</p>
        <h1 class="mt-6 text-4xl font-semibold leading-tight">{{ title }}</h1>
        <p class="mt-5 text-lg leading-8 text-[#d7e5f2]">{{ subtitle }}</p>

        <div class="mt-10 space-y-4">
          <div class="rounded-2xl bg-white/10 p-5">
            <p class="text-sm text-[#d7e5f2]">Company portal</p>
            <p class="mt-2 text-xl font-semibold">{{ company?.name || "Your company" }}</p>
          </div>
          <div class="rounded-2xl border border-white/15 p-5">
            <p class="text-sm text-[#d7e5f2]">Experience</p>
            <p class="mt-2 text-xl font-semibold">Editorial, premium and structured</p>
          </div>
        </div>
      </div>

      <div class="flex items-center justify-center">
        <div class="w-full max-w-xl rounded-[2.25rem] bg-white p-6 shadow-2xl shadow-[#17324d]/10 md:p-8">
          <slot />
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
defineProps<{
  company?: {
    name?: string | null;
  } | null;
  title: string;
  subtitle: string;
}>();
</script>
