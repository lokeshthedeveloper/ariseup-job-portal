<template>
  <section class="bg-[#f4f1ea]">
    <div class="mx-auto max-w-7xl px-6 py-10 lg:px-10">
      <div class="grid gap-6 lg:grid-cols-[1fr_280px]">
        <div class="rounded-[2rem] bg-white p-8 shadow-xl shadow-slate-300/35">
          <p class="text-xs uppercase tracking-[0.28em] text-[#7b8794]">Employee Workspace</p>
          <h1 class="mt-4 text-4xl font-semibold text-[#17324d]">{{ employee?.fullname }}</h1>
          <p class="mt-2 text-[#52606d]">{{ company?.name }}</p>
          <div class="mt-6">
            <slot />
          </div>
        </div>

        <aside class="rounded-[2rem] bg-[#17324d] p-6 text-white shadow-xl shadow-[#17324d]/20">
          <p class="text-xs uppercase tracking-[0.24em] text-[#d7e5f2]">Account</p>
          <div class="mt-6 space-y-4">
            <div>
              <p class="text-xs uppercase tracking-[0.2em] text-[#9fb3c8]">Email</p>
              <p class="mt-2 text-sm">{{ employee?.email }}</p>
            </div>
            <div>
              <p class="text-xs uppercase tracking-[0.2em] text-[#9fb3c8]">Mobile</p>
              <p class="mt-2 text-sm">{{ employee?.mobile_number }}</p>
            </div>
          </div>
        </aside>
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
    mobile_number?: string | null;
  } | null;
}>();
</script>
