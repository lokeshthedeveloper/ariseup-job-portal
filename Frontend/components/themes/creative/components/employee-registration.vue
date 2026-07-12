<template>
  <section class="bg-gradient-to-br from-primary-50 via-white to-cyan-50">
    <div class="mx-auto grid min-h-[calc(100vh-8rem)] max-w-7xl gap-10 px-6 py-14 lg:grid-cols-[1fr_1fr] lg:px-10">
      <div class="flex items-center">
        <div>
          <p class="text-xs font-semibold uppercase tracking-[0.3em] text-primary-600">Fast-track hiring</p>
          <h1 class="mt-5 text-4xl font-bold tracking-tight text-slate-900 md:text-5xl">{{ title }}</h1>
          <p class="mt-5 max-w-xl text-lg leading-8 text-slate-600">{{ subtitle }}</p>
        </div>
      </div>

      <div class="relative flex items-center justify-center">
        <div class="absolute inset-8 rounded-[2rem] bg-gradient-to-r from-primary-600 to-cyan-500 blur-3xl opacity-15" />
        <div class="relative w-full max-w-xl rounded-[2rem] bg-white p-6 shadow-2xl shadow-primary-200/70 md:p-8">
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
