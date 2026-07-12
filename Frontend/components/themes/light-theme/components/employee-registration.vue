<template>
  <section class="bg-white">
    <div class="mx-auto grid min-h-[calc(100vh-8rem)] max-w-7xl gap-12 px-6 py-14 lg:grid-cols-[1.1fr_0.9fr] lg:px-10">
      <div class="flex items-center">
        <div>
          <p class="text-xs font-semibold uppercase tracking-[0.3em] text-amber-600">Employee Portal</p>
          <h1 class="mt-5 text-4xl font-bold tracking-tight text-slate-900 md:text-5xl">{{ title }}</h1>
          <p class="mt-5 max-w-2xl text-lg leading-8 text-slate-600">{{ subtitle }}</p>

          <div class="mt-8 flex flex-wrap gap-4">
            <div class="rounded-full border border-slate-200 px-5 py-3 text-sm font-medium text-slate-700">
              {{ company?.name || "Your company" }}
            </div>
            <div class="rounded-full bg-amber-100 px-5 py-3 text-sm font-medium text-amber-800">
              Clean onboarding layout
            </div>
          </div>
        </div>
      </div>

      <div class="flex items-center justify-center">
        <div class="w-full max-w-xl rounded-[2rem] border border-slate-200 bg-slate-50 p-6 shadow-xl shadow-slate-200/70 md:p-8">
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
