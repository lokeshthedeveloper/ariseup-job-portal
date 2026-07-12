<template>
  <section class="bg-[#eef2f7]">
    <div class="mx-auto grid min-h-[calc(100vh-8rem)] max-w-7xl gap-10 px-6 py-14 lg:grid-cols-[1fr_0.95fr] lg:px-10">
      <div class="flex items-center">
        <div>
          <p class="text-xs font-semibold uppercase tracking-[0.3em] text-[#0f4c81]">Portal Login</p>
          <h1 class="mt-5 text-4xl font-bold tracking-tight text-slate-900 md:text-5xl">{{ title }}</h1>
          <p class="mt-5 max-w-2xl text-lg leading-8 text-slate-600">{{ subtitle }}</p>
          <div class="mt-8 rounded-[1.5rem] bg-[#0f4c81] px-6 py-5 text-white shadow-xl shadow-[#0f4c81]/20">
            <p class="text-sm text-secondary-100">Company portal</p>
            <p class="mt-2 text-xl font-semibold">{{ company?.name || "Your company" }}</p>
          </div>
        </div>
      </div>

      <div class="flex items-center justify-center">
        <div class="w-full max-w-lg rounded-[2rem] bg-white p-6 shadow-2xl shadow-slate-300/40 md:p-8">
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
