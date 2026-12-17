<template>
  <div
    v-if="variant === 'tabs'"
    class="bg-white border border-slate-300 rounded-xs p-2 flex flex-wrap gap-1"
  >
    <!-- 1. ENTERPRISE TABS MODE (Corporate Theme) -->
    <button
      v-for="item in items"
      :key="item.id"
      type="button"
      class="px-3.5 py-2 text-xs font-bold uppercase tracking-wider transition cursor-pointer flex items-center gap-2"
      :class="
        activeId === item.id ? 'bg-primary-700 text-white' : 'text-slate-700 hover:bg-slate-100'
      "
      @click="$emit('select', item.id)"
    >
      <span>{{ item.label }}</span>
      <span
        v-if="item.badge"
        class="px-1.5 py-0.5 text-[10px]"
        :class="activeId === item.id ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700'"
      >
        {{ item.badge }}
      </span>
    </button>
  </div>

  <div
    v-else-if="variant === 'blocks'"
    class="bg-white border-4 border-slate-950 p-3 shadow-[6px_6px_0px_0px_rgba(15,23,42,1)] flex flex-wrap gap-2"
  >
    <!-- 2. NUMBERED BRUTALIST STRIP (Bold Theme) -->
    <button
      v-for="(item, idx) in items"
      :key="item.id"
      type="button"
      class="px-3 py-1.5 text-xs font-black uppercase border-2 border-slate-950 transition cursor-pointer"
      :class="
        activeId === item.id
          ? 'bg-amber-300 text-slate-950 shadow-[2px_2px_0px_0px_rgba(15,23,42,1)]'
          : 'bg-white text-slate-900 hover:bg-slate-100'
      "
      @click="$emit('select', item.id)"
    >
      {{ String(idx + 1).padStart(2, '0') }} {{ item.label }}
    </button>
  </div>

  <div
    v-else-if="variant === 'stepper'"
    class="bg-white border border-slate-200 rounded-2xl p-3 sm:p-4 shadow-2xs"
  >
    <!-- 3. PROGRESSIVE STEPPER MODE (Default Theme Guided Wizard) -->
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
      <button
        v-for="(item, idx) in items"
        :key="item.id"
        type="button"
        class="flex items-center gap-2.5 p-2.5 rounded-xl border text-left transition cursor-pointer"
        :class="
          activeId === item.id
            ? 'border-primary-600 bg-primary-50/70 text-primary-900'
            : 'border-slate-200 bg-slate-50/50 text-slate-600 hover:bg-slate-100'
        "
        @click="$emit('select', item.id)"
      >
        <span
          class="w-6 h-6 rounded-full text-xs font-bold flex items-center justify-center shrink-0"
          :class="
            activeId === item.id ? 'bg-primary-600 text-white' : 'bg-slate-200 text-slate-700'
          "
        >
          {{ idx + 1 }}
        </span>
        <span class="text-xs font-semibold truncate">{{ item.label }}</span>
      </button>
    </div>
  </div>

  <div
    v-else-if="variant === 'pills'"
    id="candidate-quick-links-bar"
    class="p-3.5 sm:px-5 sm:py-3.5 space-y-2.5 md:sticky md:top-[calc(var(--portal-hero-header-h,120px)+0.5rem)] z-30 transition-shadow"
    :class="railSurfaceClass"
  >
    <!-- 4. HORIZONTAL QUICK LINKS BAR (Creative & Modern Variants) -->
    <div
      class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b"
      :class="dividerClass"
    >
      <div class="flex items-center gap-2">
        <svg
          class="w-3.5 h-3.5 text-primary-600 shrink-0"
          fill="none"
          stroke="currentColor"
          viewBox="0 0 24 24"
        >
          <path
            stroke-linecap="round"
            stroke-linejoin="round"
            stroke-width="2"
            d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"
          />
        </svg>
        <h2 class="text-xs font-extrabold uppercase tracking-wider" :class="titleClass">
          Quick Links
        </h2>
      </div>
      <span class="text-[11px]" :class="mutedClass"
        >Click any link to jump to a profile section</span
      >
    </div>
    <nav
      aria-label="Candidate profile quick links"
      class="flex flex-wrap items-center gap-1.5 sm:gap-2"
    >
      <a
        v-for="item in items"
        :key="item.id"
        :href="sectionHref(item.id)"
        class="group inline-flex items-center gap-1.5 text-xs transition cursor-pointer"
        :class="pillItemClass(activeId === item.id)"
        @click.prevent="$emit('select', item.id)"
      >
        <svg
          class="w-3 h-3 shrink-0 transition-transform group-hover:translate-x-0.5"
          :class="
            activeId === item.id ? 'text-white/90' : 'text-primary-500 group-hover:text-primary-700'
          "
          fill="none"
          stroke="currentColor"
          viewBox="0 0 24 24"
        >
          <path
            v-if="item.id === 'all'"
            stroke-linecap="round"
            stroke-linejoin="round"
            stroke-width="2.2"
            d="M4 6h16M4 12h16M4 18h16"
          />
          <path
            v-else
            stroke-linecap="round"
            stroke-linejoin="round"
            stroke-width="2.2"
            d="M13 7l5 5m0 0l-5 5m5-5H6"
          />
        </svg>
        <span
          :class="
            themeSlug === 'creative' && activeId !== item.id
              ? 'underline decoration-primary-300/80 underline-offset-4 group-hover:decoration-primary-600'
              : 'group-hover:underline underline-offset-4'
          "
        >
          {{ item.label }}
        </span>
        <span
          v-if="item.badge"
          class="px-1.5 py-0.5 rounded-full text-[10px] font-bold leading-none"
          :class="
            activeId === item.id ? 'bg-white/20 text-white' : 'bg-primary-100/80 text-primary-800'
          "
        >
          {{ item.badge }}
        </span>
        <span
          v-else-if="themeSlug === 'creative' && item.actionLabel"
          class="text-[10px] font-bold uppercase tracking-wide"
          :class="activeId === item.id ? 'text-white/85' : 'text-secondary-600'"
        >
          {{ item.actionLabel }}
        </span>
      </a>
    </nav>
  </div>

  <aside
    v-else
    class="p-5 space-y-3 h-fit lg:sticky lg:top-[calc(var(--portal-hero-header-h,120px)+1rem)]"
    :class="railSurfaceClass"
  >
    <!-- 5. VERTICAL STICKY INDEX RAIL (Left Rail / Right Rail / Roman Folio Index) -->
    <div class="flex items-center justify-between pb-3 border-b" :class="dividerClass">
      <h2 class="text-base" :class="titleClass">
        {{ variant === 'roman' ? 'Folio Index' : 'Quick links' }}
      </h2>
      <span class="text-[11px]" :class="mutedClass">
        {{ variant === 'roman' ? 'Chapters' : 'Sections' }}
      </span>
    </div>

    <nav aria-label="Candidate profile quick links" class="flex flex-col gap-1">
      <a
        v-for="(item, idx) in items"
        :key="item.id"
        :href="sectionHref(item.id)"
        class="group w-full flex items-center justify-between gap-2 px-3 py-2 text-left text-xs sm:text-sm transition cursor-pointer"
        :class="verticalItemClass(activeId === item.id)"
        @click.prevent="$emit('select', item.id)"
      >
        <span class="truncate group-hover:underline underline-offset-4">
          <span v-if="variant === 'roman'" class="font-mono text-xs mr-1.5 opacity-70">
            {{ romanNumeral(idx) }}.
          </span>
          {{ item.label }}
        </span>
        <span
          v-if="item.actionLabel"
          class="text-xs font-semibold shrink-0"
          :class="actionLabelClass(activeId === item.id)"
        >
          {{ item.actionLabel }}
        </span>
      </a>
    </nav>
  </aside>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { getThemeProfile, type ThemeSlug } from '~/utils/themeTokens';

export interface QuickLinkSectionItem {
  id: string;
  label: string;
  actionLabel?: string;
  badge?: string;
}

const props = defineProps<{
  themeSlug: ThemeSlug;
  items: QuickLinkSectionItem[];
  activeId: string;
  variant: 'left' | 'right' | 'pills' | 'stepper' | 'tabs' | 'blocks' | 'roman';
}>();

defineEmits<{
  select: [id: string];
}>();

const themeProfile = computed(() => getThemeProfile(props.themeSlug));

const romanNumerals = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
const romanNumeral = (idx: number) => romanNumerals[idx] || String(idx + 1);
const sectionHref = (id: string) => (id === 'all' ? '#profile-sections-start' : `#sec-${id}`);

const railSurfaceClass = computed(() => {
  switch (props.themeSlug) {
    case 'light-theme':
      return 'bg-white border border-sky-100 rounded-3xl shadow-sm';
    case 'dark-theme':
      return 'bg-slate-900 border border-slate-800 rounded-2xl shadow-lg';
    case 'creative':
      return 'bg-white/95 backdrop-blur-md border-2 border-primary-100 rounded-2xl shadow-sm';
    case 'classic':
      return 'bg-white border-2 border-stone-300 rounded-md font-serif';
    case 'modern':
      return 'bg-white/95 backdrop-blur-md border border-zinc-200 rounded-2xl shadow-xs';
    case 'professional':
      return 'bg-white border border-slate-200 border-l-4 border-l-primary-600 rounded-xl shadow-xs';
    default:
      return 'bg-white border border-slate-200 rounded-2xl shadow-xs';
  }
});

const titleClass = computed(() => themeProfile.value.headingClass);
const mutedClass = computed(() => themeProfile.value.mutedTextClass);
const dividerClass = computed(() => themeProfile.value.dividerClass);

const pillItemClass = (active: boolean) => {
  if (props.themeSlug === 'creative') {
    return active
      ? 'px-3 py-1.5 rounded-lg bg-gradient-to-r from-primary-600 to-secondary-600 text-white font-bold shadow-xs'
      : 'px-2.5 py-1.5 rounded-lg text-primary-700 hover:text-primary-900 hover:bg-primary-50/85 font-semibold';
  }
  return active
    ? `px-3.5 py-1.5 ${themeProfile.value.tabActiveClass}`
    : `px-3.5 py-1.5 ${themeProfile.value.tabInactiveClass}`;
};

const verticalItemClass = (active: boolean) => {
  if (props.themeSlug === 'dark-theme') {
    return active
      ? 'bg-primary-600/20 text-primary-300 rounded-lg font-semibold'
      : 'text-slate-300 hover:bg-slate-800 rounded-lg';
  }
  if (props.themeSlug === 'classic') {
    return active
      ? 'bg-stone-900 text-white rounded-xs font-semibold'
      : 'text-stone-700 hover:bg-stone-100 rounded-xs';
  }
  return active
    ? 'bg-primary-50/80 text-primary-700 rounded-xl font-semibold'
    : `${themeProfile.value.bodyTextClass} hover:bg-slate-50 rounded-xl`;
};

const actionLabelClass = (active: boolean) => {
  if (props.themeSlug === 'dark-theme') return active ? 'text-primary-300' : 'text-primary-400';
  if (props.themeSlug === 'classic') return active ? 'text-stone-200' : 'text-stone-500';
  return 'text-primary-600';
};
</script>
