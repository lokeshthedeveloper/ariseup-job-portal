<template>
  <div
    v-if="companies.length > 0"
    class="py-6 border-y"
    :class="
      darkStrip
        ? 'bg-slate-950 border-slate-900 text-slate-200'
        : isDark
          ? 'bg-slate-900/60 border-slate-800 text-slate-300'
          : 'bg-slate-900 border-slate-800 text-slate-200'
    "
  >
    <div :class="[containerClass, 'space-y-4']">
      <p class="text-center text-xs font-semibold uppercase tracking-widest text-slate-400">
        Trusted by {{ hiringCompaniesCount || companies.length }} verified hiring organizations on
        {{ companyName }}
      </p>
      <div class="flex flex-wrap items-center justify-center gap-x-10 gap-y-4">
        <NuxtLink
          v-for="emp in companies.slice(0, 6)"
          :key="emp.id"
          :to="`/jobs?employer_id=${emp.id}`"
          class="inline-flex items-center gap-2.5 opacity-80 hover:opacity-100 transition group"
        >
          <img
            v-if="emp.logo_url"
            :src="emp.logo_url"
            :alt="emp.company_name"
            class="w-7 h-7 rounded-md object-contain bg-white p-0.5"
          />
          <span
            v-else
            class="w-7 h-7 rounded-md bg-white/10 text-white text-[11px] font-bold flex items-center justify-center"
          >
            {{ emp.company_name.slice(0, 2).toUpperCase() }}
          </span>
          <span
            class="text-sm font-bold tracking-tight text-slate-100 group-hover:text-primary-300"
          >
            {{ emp.company_name }}
          </span>
        </NuxtLink>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
withDefaults(
  defineProps<{
    isDark?: boolean;
    darkStrip?: boolean;
    containerClass?: string;
  }>(),
  {
    isDark: false,
    darkStrip: true,
    containerClass: 'section-width-standard',
  },
);

const { companyName } = useThemeConfig();
const { hiringCompaniesCount } = usePortalPublicSummary();
const { companies } = usePortalCompanies(6);
</script>
