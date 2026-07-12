<template>
  <section class="bg-[#eef2f7]">
    <div class="mx-auto max-w-7xl px-6 py-10 lg:px-10">
      <div class="rounded-[2rem] bg-[#0f4c81] p-8 text-white shadow-2xl shadow-[#0f4c81]/20">
        <p class="text-xs uppercase tracking-[0.3em] text-secondary-100">Employee Dashboard</p>
        <div class="mt-4 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
          <div>
            <h1 class="text-4xl font-semibold">{{ employee?.fullname }}</h1>
            <p class="mt-2 text-secondary-100">{{ company?.name }}</p>
          </div>
          <div class="rounded-2xl bg-white/10 px-5 py-4">
            <p class="text-xs uppercase tracking-[0.2em] text-secondary-100">Email</p>
            <p class="mt-2 text-sm font-medium">{{ employee?.email }}</p>
          </div>
        </div>
      </div>

      <div class="mt-8">
        <slot />
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
defineProps<{
  company?: {
    name?: string | null;
  } | null;
  employee?: {
    fullname?: string | null;
    email?: string | null;
  } | null;
}>();
</script>
