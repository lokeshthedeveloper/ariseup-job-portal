<template>
  <section class="bg-gradient-to-b from-amber-50 via-white to-white">
    <div class="mx-auto max-w-7xl px-6 py-10 lg:px-10">
      <div class="rounded-[2rem] border border-amber-200 bg-white p-8 shadow-xl shadow-amber-100/70">
        <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
          <div>
            <p class="text-xs uppercase tracking-[0.3em] text-amber-600">Employee Dashboard</p>
            <h1 class="mt-4 text-4xl font-semibold text-slate-900">{{ employee?.fullname }}</h1>
            <p class="mt-2 text-slate-600">{{ company?.name }}</p>
          </div>
          <div class="rounded-2xl bg-amber-50 px-5 py-4">
            <p class="text-xs uppercase tracking-[0.2em] text-amber-600">Contact</p>
            <p class="mt-2 text-sm font-medium text-slate-900">{{ employee?.mobile_number }}</p>
          </div>
        </div>
      </div>

      <div class="mt-8 space-y-6">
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
    mobile_number?: string | null;
  } | null;
}>();
</script>
