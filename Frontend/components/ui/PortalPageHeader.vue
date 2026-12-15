<template>
  <div class="space-y-4">
    <ThemeBreadcrumb
      v-if="breadcrumbs && breadcrumbs.length > 0"
      :items="breadcrumbs"
      :theme-slug="slug"
    />

    <!-- BOLD THEME: Stamped neo-brutalist yellow banner -->
    <div
      v-if="slug === 'bold'"
      class="bg-amber-300 border-4 border-slate-950 p-6 shadow-[8px_8px_0px_0px_rgba(15,23,42,1)] flex flex-wrap items-center justify-between gap-4"
    >
      <div class="space-y-1 min-w-0">
        <span
          v-if="kicker"
          class="inline-block bg-slate-950 text-amber-300 px-2.5 py-0.5 text-[11px] font-black uppercase tracking-widest"
        >
          {{ kicker }}
        </span>
        <h1 class="text-2xl sm:text-3xl font-black uppercase text-slate-950 leading-tight">
          {{ title }}
        </h1>
        <p v-if="subtitle" class="text-sm font-bold text-slate-900">{{ subtitle }}</p>
      </div>
      <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2">
        <slot name="actions" />
      </div>
    </div>

    <!-- CLASSIC THEME: Editorial serif header rule -->
    <div
      v-else-if="slug === 'classic'"
      class="bg-white border border-stone-300 border-b-4 border-b-primary-700 rounded-md p-6 flex flex-wrap items-end justify-between gap-4 shadow-2xs"
    >
      <div class="space-y-1 min-w-0">
        <p v-if="kicker" class="text-xs font-serif italic text-primary-700">{{ kicker }}</p>
        <h1 class="text-2xl sm:text-3xl font-serif font-bold text-stone-900">{{ title }}</h1>
        <p v-if="subtitle" class="text-sm font-sans text-stone-600">{{ subtitle }}</p>
      </div>
      <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2">
        <slot name="actions" />
      </div>
    </div>

    <!-- CREATIVE THEME: Vibrant studio gradient showcase banner -->
    <div
      v-else-if="slug === 'creative'"
      class="relative overflow-hidden rounded-[2rem] bg-gradient-to-r from-primary-600 via-secondary-600 to-slate-900 text-white p-6 md:p-7 shadow-xl flex flex-wrap items-center justify-between gap-4"
    >
      <div class="space-y-1 min-w-0">
        <span
          v-if="kicker"
          class="inline-flex px-3 py-0.5 rounded-full bg-white/15 text-[11px] font-extrabold uppercase tracking-wider text-white"
        >
          {{ kicker }}
        </span>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-white">{{ title }}</h1>
        <p v-if="subtitle" class="text-sm text-white/85">{{ subtitle }}</p>
      </div>
      <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2">
        <slot name="actions" />
      </div>
    </div>

    <!-- CORPORATE THEME: Structured top-ruled enterprise ribbon -->
    <div
      v-else-if="slug === 'corporate-theme'"
      class="bg-white border border-slate-300 border-t-4 border-t-primary-700 rounded-xs p-5 flex flex-wrap items-center justify-between gap-4"
    >
      <div class="space-y-1 min-w-0">
        <p v-if="kicker" class="text-[11px] font-bold uppercase tracking-[0.2em] text-primary-700">
          {{ kicker }}
        </p>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-950">{{ title }}</h1>
        <p v-if="subtitle" class="text-xs sm:text-sm text-slate-500">{{ subtitle }}</p>
      </div>
      <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2">
        <slot name="actions" />
      </div>
    </div>

    <!-- DEFAULT / DARK / LIGHT / MODERN / PROFESSIONAL -->
    <div
      v-else
      class="p-6 flex flex-wrap items-center justify-between gap-4"
      :class="profile.surfaceClass"
    >
      <div class="space-y-1 min-w-0">
        <span v-if="kicker" :class="profile.kickerClass">{{ kicker }}</span>
        <h1 class="text-2xl sm:text-3xl" :class="profile.headingClass">{{ title }}</h1>
        <p v-if="subtitle" class="text-sm" :class="profile.mutedTextClass">{{ subtitle }}</p>
      </div>
      <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2">
        <slot name="actions" />
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import ThemeBreadcrumb, {
  type BreadcrumbItem,
} from '~/components/website/shared/ThemeBreadcrumb.vue';
import { getThemeProfile, normalizeThemeSlug } from '~/utils/themeTokens';

interface Props {
  title: string;
  subtitle?: string;
  kicker?: string;
  breadcrumbs?: BreadcrumbItem[];
  themeSlug?: string | null;
}

const props = withDefaults(defineProps<Props>(), {
  subtitle: '',
  kicker: '',
  breadcrumbs: undefined,
  themeSlug: null,
});

const { themeSlug: activeThemeSlug } = useThemeConfig();
const slug = computed(() => normalizeThemeSlug(props.themeSlug || activeThemeSlug.value));
const profile = computed(() => getThemeProfile(slug.value));
</script>
