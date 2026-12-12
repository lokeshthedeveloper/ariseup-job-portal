<template>
  <div v-if="companies.length > 0" class="py-6 border-y" :class="stripTheme.wrapper">
    <div :class="[containerClass, 'space-y-4']">
      <p
        class="text-center text-xs font-semibold uppercase tracking-widest"
        :class="stripTheme.kicker"
      >
        Trusted by {{ hiringCompaniesCount || companies.length }} verified hiring organizations on
        {{ companyName }}
      </p>
      <div class="flex flex-wrap items-center justify-center gap-x-8 gap-y-3">
        <NuxtLink
          v-for="emp in companies.slice(0, 6)"
          :key="emp.id"
          :to="`/jobs?employer_id=${emp.id}`"
          class="inline-flex items-center gap-2.5 transition group"
          :class="stripTheme.item"
        >
          <img
            v-if="emp.logo_url"
            :src="emp.logo_url"
            :alt="emp.company_name"
            class="w-7 h-7 rounded-md object-contain bg-white p-0.5 border border-black/10"
          />
          <span
            v-else
            class="w-7 h-7 text-[11px] font-bold flex items-center justify-center"
            :class="stripTheme.avatar"
          >
            {{ emp.company_name.slice(0, 2).toUpperCase() }}
          </span>
          <span class="text-sm font-bold tracking-tight" :class="stripTheme.name">
            {{ emp.company_name }}
          </span>
        </NuxtLink>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { normalizeThemeSlug } from '~/utils/themeTokens';

const props = withDefaults(
  defineProps<{
    themeSlug?: string;
    isDark?: boolean;
    darkStrip?: boolean;
    containerClass?: string;
  }>(),
  {
    themeSlug: 'default-theme',
    isDark: false,
    darkStrip: true,
    containerClass: 'section-width-standard',
  },
);

const { companyName } = useThemeConfig();
const { hiringCompaniesCount } = usePortalPublicSummary();
const { companies } = usePortalCompanies(6);

const normalizedSlug = computed(() => normalizeThemeSlug(props.themeSlug));

const stripTheme = computed(() => {
  switch (normalizedSlug.value) {
    case 'bold':
      return {
        wrapper: 'bg-amber-300 border-y-4 border-slate-950 text-slate-950',
        kicker: 'text-slate-950 font-black',
        item: 'px-3 py-1 bg-white border-2 border-slate-950 shadow-[3px_3px_0px_0px_rgba(15,23,42,1)] hover:bg-slate-950 hover:text-white',
        avatar: 'bg-slate-950 text-amber-300 rounded-none',
        name: 'uppercase text-current',
      };
    case 'classic':
      return {
        wrapper: 'bg-stone-100/90 border-y border-stone-200 text-stone-800',
        kicker: 'text-stone-500 font-sans',
        item: 'px-3.5 py-1.5 rounded-md bg-white border border-stone-200 shadow-sm hover:border-primary-700',
        avatar: 'bg-stone-800 text-stone-50 rounded-sm font-serif',
        name: 'text-stone-900 group-hover:text-primary-700',
      };
    case 'light-theme':
      return {
        wrapper: 'bg-sky-50/70 border-sky-100 text-slate-700',
        kicker: 'text-sky-700/80',
        item: 'px-3.5 py-1.5 rounded-full bg-white border border-sky-100 shadow-2xs hover:border-primary-300',
        avatar: 'bg-primary-50 text-primary-700 rounded-full',
        name: 'text-slate-800 group-hover:text-primary-600',
      };
    case 'modern':
      return {
        wrapper: 'bg-zinc-50 border-zinc-200/80 text-zinc-700',
        kicker: 'text-zinc-500',
        item: 'px-3 py-1.5 rounded-full bg-white border border-zinc-200/80 hover:border-zinc-950 transition',
        avatar: 'bg-zinc-950 text-white rounded-full',
        name: 'text-zinc-900',
      };
    case 'creative':
      return {
        wrapper:
          'bg-gradient-to-r from-primary-600 via-secondary-600 to-primary-700 border-primary-500 text-white',
        kicker: 'text-white/80',
        item: 'px-3.5 py-1.5 rounded-2xl bg-white/15 hover:bg-white/25 backdrop-blur-xs text-white',
        avatar: 'bg-white text-primary-700 rounded-xl',
        name: 'text-white',
      };
    case 'dark-theme':
      return {
        wrapper: 'bg-slate-950/90 border-slate-800 text-slate-300',
        kicker: 'text-primary-300',
        item: 'opacity-85 hover:opacity-100',
        avatar: 'bg-slate-800 text-primary-300 border border-slate-700 rounded-lg',
        name: 'text-slate-100 group-hover:text-primary-300',
      };
    default:
      if (!props.darkStrip && !props.isDark) {
        return {
          wrapper: 'bg-slate-50 border-slate-200 text-slate-700',
          kicker: 'text-slate-500',
          item: 'opacity-85 hover:opacity-100',
          avatar: 'bg-slate-200 text-slate-800 rounded-md',
          name: 'text-slate-900 group-hover:text-primary-600',
        };
      }
      return {
        wrapper: 'bg-slate-950 border-slate-900 text-slate-200',
        kicker: 'text-slate-400',
        item: 'opacity-85 hover:opacity-100',
        avatar: 'bg-white/10 text-white rounded-md',
        name: 'text-slate-100 group-hover:text-primary-300',
      };
  }
});
</script>
