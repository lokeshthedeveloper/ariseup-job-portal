<template>
  <section class="min-h-[calc(100vh-10rem)] flex items-center justify-center bg-gradient-to-br from-primary-50 to-secondary-50 py-16 px-4">
    <!-- Neon brand grids in the background -->
    <div class="absolute inset-0 opacity-[0.04] pointer-events-none" style="background-image: radial-gradient(circle, rgb(var(--color-primary-500)) 2px, transparent 2px); background-size: 20px 20px;"></div>

    <div class="w-full max-w-2xl bg-white border-4 border-primary-500 p-8 shadow-[12px_12px_0px_0px_rgba(var(--color-secondary-500),1)] transition duration-300">
      <div class="text-center mb-8 border-b-4 border-primary-500 pb-6">
        <span class="inline-block bg-secondary-500 text-white border-2 border-primary-500 font-black uppercase text-xs px-3 py-1 shadow-[3px_3px_0px_0px_rgba(var(--color-primary-600),1)]">
          {{ company?.name || 'Portal' }}
        </span>
        <h2 class="text-3xl font-black uppercase tracking-wider mt-4 text-primary-700">{{ title }}</h2>
        <p class="text-secondary-600 font-bold mt-2 text-sm">{{ subtitle }}</p>
      </div>
      <slot />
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
