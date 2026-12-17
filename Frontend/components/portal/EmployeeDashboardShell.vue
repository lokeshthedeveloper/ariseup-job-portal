<template>
  <section
    v-if="isVisible"
    :class="[
      profile.pageBgClass,
      dashboardSpacingClass,
      sectionFrameClass,
      'min-h-[78vh]',
      profile.fontClass,
    ]"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-6']">
      <!-- MODE 1: STUDIO TABS (Creative) -->
      <template v-if="effectiveMode === 'studio-tabs'">
        <div
          v-if="showHeaderCard"
          class="relative overflow-hidden rounded-[2rem] bg-gradient-to-br from-primary-600 via-secondary-600 to-slate-900 p-6 md:p-7 text-white shadow-xl flex flex-col lg:flex-row lg:items-center justify-between gap-4"
          :class="cardFrameClass"
          :style="cardSurfaceStyle"
        >
          <div class="space-y-1">
            <span
              class="inline-flex px-3 py-1 rounded-full bg-white/15 text-[11px] font-extrabold uppercase tracking-widest text-white"
            >
              {{ kicker || headingText || 'Creative Career Studio' }}
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-white" :style="headingStyle">
              {{ pageTitle || employee?.fullname || 'Welcome Back' }}
            </h1>
            <p class="text-sm text-white/85" :style="subheadingStyle">
              {{
                pageSubtitle || subheadingText || `${company?.name || 'Portal'} career workspace`
              }}
            </p>
          </div>
          <div class="flex flex-wrap items-center gap-3">
            <slot name="header-actions" />
            <div
              class="rounded-2xl bg-white/15 backdrop-blur-md border border-white/25 px-4 py-2.5 text-xs"
            >
              <span class="block text-white/75 uppercase tracking-wider font-bold"
                >Member Account</span
              >
              <span class="text-sm font-bold text-white">{{ employee?.email || 'Candidate' }}</span>
            </div>
          </div>
        </div>
      </template>

      <!-- MODE 2: BRUTALIST BLOCKS (Bold) -->
      <template v-else-if="effectiveMode === 'brutalist-blocks'">
        <div
          v-if="showHeaderCard"
          class="bg-slate-950 text-white border-4 border-slate-950 p-6 md:p-7 shadow-[8px_8px_0px_0px_rgb(var(--color-primary-600))] flex flex-col lg:flex-row lg:items-end justify-between gap-4"
          :class="cardFrameClass"
          :style="cardSurfaceStyle"
        >
          <div>
            <span
              class="inline-block bg-amber-300 text-slate-950 px-2.5 py-0.5 text-xs font-black uppercase tracking-widest"
            >
              {{ kicker || headingText || 'CANDIDATE HUB' }}
            </span>
            <h1
              class="mt-2 text-3xl sm:text-4xl font-black uppercase text-white"
              :style="headingStyle"
            >
              {{ pageTitle || employee?.fullname || 'Candidate Workspace' }}
            </h1>
            <p class="mt-1 text-sm font-medium text-slate-300" :style="subheadingStyle">
              {{
                pageSubtitle || subheadingText || `${company?.name || 'Portal'} member dashboard`
              }}
            </p>
          </div>
          <div class="flex flex-wrap items-center gap-3">
            <slot name="header-actions" />
            <div
              class="bg-amber-300 text-slate-950 border-4 border-white px-4 py-2 text-xs font-black uppercase"
            >
              {{ employee?.email || 'MEMBER' }}
            </div>
          </div>
        </div>
      </template>

      <!-- MODE 3: ENTERPRISE TABS (Corporate) -->
      <template v-else-if="effectiveMode === 'enterprise-tabs'">
        <div
          v-if="showHeaderCard"
          class="bg-white border border-slate-300 border-t-4 border-t-primary-700 rounded-xs p-6 flex flex-wrap items-center justify-between gap-4"
          :class="cardFrameClass"
          :style="cardSurfaceStyle"
        >
          <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-primary-700">
              {{ kicker || headingText || 'Enterprise Candidate Record' }}
            </p>
            <h1 class="text-2xl font-bold text-slate-950 mt-0.5" :style="headingStyle">
              {{ pageTitle || employee?.fullname || 'Candidate Portal' }}
            </h1>
            <p class="text-xs text-slate-500 mt-0.5" :style="subheadingStyle">
              {{
                pageSubtitle ||
                subheadingText ||
                `${company?.name || 'Portal'} • ${employee?.email || ''}`
              }}
            </p>
          </div>
          <div class="flex flex-wrap items-center gap-3">
            <slot name="header-actions" />
            <span
              class="px-3 py-1 border border-slate-300 bg-slate-50 font-mono text-xs font-bold text-slate-700"
            >
              {{ employee?.email || 'VERIFIED' }}
            </span>
          </div>
        </div>
      </template>

      <!-- MODE 4: FLOATING TOPBAR (Light Glass) -->
      <template v-else-if="effectiveMode === 'floating-topbar'">
        <div
          v-if="showHeaderCard"
          class="bg-white/85 backdrop-blur-xl border border-white ring-1 ring-slate-200/70 rounded-3xl p-6 shadow-sm flex flex-wrap items-center justify-between gap-4"
          :class="cardFrameClass"
          :style="cardSurfaceStyle"
        >
          <div class="space-y-1">
            <span :class="profile.kickerClass">{{
              kicker || headingText || 'Personal Workspace'
            }}</span>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-800" :style="headingStyle">
              {{ pageTitle || employee?.fullname || 'Welcome Back' }}
            </h1>
            <p class="text-sm text-slate-500" :style="subheadingStyle">
              {{ pageSubtitle || subheadingText || `${company?.name || 'Portal'} career space` }}
            </p>
          </div>
          <div class="flex flex-wrap items-center gap-2">
            <slot name="header-actions">
              <NuxtLink
                to="/employee/profile"
                class="px-4 py-2 text-xs"
                :class="profile.primaryBtnClass"
              >
                Edit Profile
              </NuxtLink>
            </slot>
          </div>
        </div>
      </template>

      <!-- MODE 5: DARK / CLASSIC / MODERN / PROFESSIONAL / DEFAULT WELCOME CARDS -->
      <template v-else>
        <template v-if="showHeaderCard">
          <div
            v-if="effectiveMode === 'obsidian-command'"
            class="relative overflow-hidden rounded-2xl bg-slate-900 border border-slate-800 p-6 md:p-7 shadow-2xl"
            :class="cardFrameClass"
            :style="cardSurfaceStyle"
          >
            <div
              class="pointer-events-none absolute -top-20 -right-20 w-72 h-72 rounded-full bg-primary-600/20 blur-3xl"
            />
            <div
              class="relative z-10 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between"
            >
              <div>
                <span
                  class="text-xs font-mono font-bold uppercase tracking-widest text-primary-400"
                >
                  {{ kicker || headingText || 'CANDIDATE CONSOLE' }}
                </span>
                <h1 class="mt-2 text-2xl sm:text-3xl font-bold text-white" :style="headingStyle">
                  {{ pageTitle || employee?.fullname || 'Candidate Workspace' }}
                </h1>
                <p class="mt-1 text-sm text-slate-400" :style="subheadingStyle">
                  {{
                    pageSubtitle ||
                    subheadingText ||
                    `${company?.name || 'Portal'} active career console`
                  }}
                </p>
              </div>
              <div class="flex flex-wrap items-center gap-3">
                <slot name="header-actions" />
                <div class="rounded-xl bg-slate-950 border border-slate-800 px-4 py-2.5 text-xs">
                  <span class="block font-mono text-slate-400 uppercase">Session</span>
                  <span class="font-semibold text-white">{{
                    employee?.email || 'Authenticated'
                  }}</span>
                </div>
              </div>
            </div>
          </div>

          <div
            v-else-if="effectiveMode === 'editorial-masthead'"
            class="bg-stone-900 text-stone-50 border-b-4 border-primary-700 rounded-md p-6 md:p-7 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between"
            :class="cardFrameClass"
            :style="cardSurfaceStyle"
          >
            <div>
              <p class="text-xs font-serif italic text-primary-300">
                {{ kicker || headingText || 'Member Folio' }}
              </p>
              <h1 class="mt-1.5 text-3xl font-serif font-bold text-white" :style="headingStyle">
                {{ pageTitle || employee?.fullname || 'Candidate Folio' }}
              </h1>
              <p class="mt-1 text-sm text-stone-300" :style="subheadingStyle">
                {{
                  pageSubtitle || subheadingText || `${company?.name || 'Portal'} member dashboard`
                }}
              </p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
              <slot name="header-actions" />
              <div class="border border-stone-700 rounded px-4 py-2 text-xs">
                <span class="text-stone-400 block">Registered Email</span>
                <span class="font-semibold text-stone-100">{{ employee?.email }}</span>
              </div>
            </div>
          </div>

          <div
            v-else-if="effectiveMode === 'compact-rail'"
            class="bg-white border border-zinc-200 rounded-2xl p-5 flex flex-wrap items-center justify-between gap-4"
            :class="cardFrameClass"
            :style="cardSurfaceStyle"
          >
            <div class="space-y-0.5">
              <span :class="profile.kickerClass">{{
                kicker || headingText || 'Candidate App'
              }}</span>
              <h1
                class="text-2xl font-extrabold tracking-tight text-zinc-950"
                :style="headingStyle"
              >
                {{ pageTitle || employee?.fullname || 'Workspace' }}
              </h1>
              <p class="text-xs text-zinc-500" :style="subheadingStyle">
                {{
                  pageSubtitle || subheadingText || `${company?.name || 'Portal'} active account`
                }}
              </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
              <slot name="header-actions" />
              <span :class="profile.codeChipClass">{{ employee?.email || 'MEMBER' }}</span>
            </div>
          </div>

          <div
            v-else-if="effectiveMode === 'executive-dock'"
            class="bg-white border border-slate-200 border-l-4 border-l-primary-600 rounded-lg p-6 shadow-xs flex flex-wrap items-center justify-between gap-4"
            :class="cardFrameClass"
            :style="cardSurfaceStyle"
          >
            <div>
              <span :class="profile.kickerClass">{{
                kicker || headingText || 'Candidate Executive View'
              }}</span>
              <h1
                class="text-2xl sm:text-3xl mt-1"
                :class="profile.headingClass"
                :style="headingStyle"
              >
                {{ pageTitle || employee?.fullname || 'Welcome Back' }}
              </h1>
              <p class="text-sm mt-0.5" :class="profile.mutedTextClass" :style="subheadingStyle">
                {{
                  pageSubtitle || subheadingText || `${company?.name || 'Portal'} career management`
                }}
              </p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
              <slot name="header-actions" />
              <div :class="profile.subPanelClass" class="px-4 py-2.5 text-xs">
                <span class="block text-[10px] font-bold uppercase text-slate-400">Account</span>
                <strong class="text-slate-800">{{ employee?.email }}</strong>
              </div>
            </div>
          </div>

          <div
            v-else
            class="rounded-2xl bg-gradient-to-r from-primary-700 via-primary-800 to-secondary-800 p-6 sm:p-7 text-white shadow-lg flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between"
            :class="cardFrameClass"
            :style="cardSurfaceStyle"
          >
            <div>
              <p class="text-xs font-semibold uppercase tracking-[0.2em] text-white/75">
                {{ kicker || headingText || 'Candidate Workspace' }}
              </p>
              <h1 class="mt-2 text-2xl sm:text-3xl font-bold" :style="headingStyle">
                {{ pageTitle || employee?.fullname || 'Welcome Back' }}
              </h1>
              <p class="mt-1 text-sm text-white/80" :style="subheadingStyle">
                {{
                  pageSubtitle || subheadingText || `${company?.name || 'Portal'} career workspace`
                }}
              </p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
              <slot name="header-actions" />
              <div class="rounded-xl bg-white/10 px-4 py-2.5 text-sm">
                <span class="text-xs text-white/70 block">Account</span>
                <span class="font-medium">{{ employee?.email || 'Authenticated Candidate' }}</span>
              </div>
            </div>
          </div>
        </template>
      </template>

      <div class="space-y-6 min-w-0">
        <slot
          :profile="profile"
          :card-class="cardClass"
          :card-surface-style="cardSurfaceStyle"
          :input-class="profile.inputClass"
          :select-class="profile.selectClass"
          :textarea-class="profile.textareaClass"
          :primary-btn-class="profile.primaryBtnClass"
          :outline-btn-class="profile.outlineBtnClass"
          :sub-panel-class="profile.subPanelClass"
          :is-dark="profile.isDark"
        />
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { getCardVariantClass, getThemeProfile, normalizeThemeSlug } from '~/utils/themeTokens';

interface Props {
  themeSlug?: string | null;
  pageTitle?: string;
  pageSubtitle?: string;
  kicker?: string;
  showWelcomeCard?: boolean;
  company?: { name?: string | null; website?: string | null } | null;
  employee?: {
    fullname?: string | null;
    email?: string | null;
    mobile_number?: string | null;
    public_slug?: string | null;
    is_public_profile?: boolean | null;
  } | null;
}

const props = withDefaults(defineProps<Props>(), {
  themeSlug: null,
  pageTitle: '',
  pageSubtitle: '',
  kicker: '',
  showWelcomeCard: true,
  company: null,
  employee: null,
});

const {
  settings,
  isVisible,
  headingText,
  subheadingText,
  containerStyle,
  containerClass,
  sectionFrameClass,
  headingStyle,
  subheadingStyle,
  resolvedThemeSlug,
  cardStyle,
  cardSurfaceStyle,
  cardFrameClass,
  navStyle,
  sidebarPosition,
  isSectionShown,
} = useComponentSettings('employee-dashboard', {
  heading_text: 'Candidate Workspace',
  subheading_text: 'Manage your applications, saved jobs, interviews, and resume profile.',
});

const showHeaderCard = computed(
  () => props.showWelcomeCard && isSectionShown('show_header_card', true),
);

const dashboardSpacingClass = computed(() => {
  const s = settings.value?.spacing;
  if (s === 'compact') return 'py-3 md:py-4';
  if (s === 'spacious') return 'py-14 md:py-20';
  return 'py-6 md:py-8';
});

const effectiveSlug = computed(() =>
  normalizeThemeSlug(props.themeSlug || resolvedThemeSlug.value),
);
const profile = computed(() => getThemeProfile(effectiveSlug.value));
const cardClass = computed(() =>
  [getCardVariantClass(cardStyle.value, effectiveSlug.value), cardFrameClass.value]
    .filter(Boolean)
    .join(' '),
);

const effectiveMode = computed(() => {
  if (navStyle.value === 'tabs' || sidebarPosition.value === 'top') {
    if (effectiveSlug.value === 'bold') return 'brutalist-blocks';
    if (effectiveSlug.value === 'creative') return 'studio-tabs';
    if (effectiveSlug.value === 'light-theme') return 'floating-topbar';
    return 'enterprise-tabs';
  }
  return profile.value.workspaceNavMode;
});
</script>
