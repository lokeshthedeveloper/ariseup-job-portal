<template>
  <section
    v-if="isVisible"
    :class="[profile.pageBgClass, 'py-8 md:py-10 min-h-[78vh]', profile.fontClass]"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-6']">
      <!-- MODE 1: STUDIO TABS (Creative) -->
      <template v-if="effectiveMode === 'studio-tabs'">
        <div
          v-if="showHeaderCard || showSidebar"
          class="relative overflow-hidden rounded-[2rem] bg-gradient-to-br from-primary-600 via-secondary-600 to-slate-900 p-7 text-white shadow-xl space-y-5"
        >
          <div
            v-if="showHeaderCard"
            class="flex flex-col lg:flex-row lg:items-center justify-between gap-4"
          >
            <div class="space-y-1">
              <span
                class="inline-flex px-3 py-1 rounded-full bg-white/15 text-[11px] font-extrabold uppercase tracking-widest text-white"
              >
                {{ headingText || 'Creative Career Studio' }}
              </span>
              <h1 class="text-2xl sm:text-3xl font-extrabold text-white" :style="headingStyle">
                {{ employee?.fullname || 'Welcome Back' }}
              </h1>
              <p class="text-sm text-white/85" :style="subheadingStyle">
                {{ subheadingText || `${company?.name || 'Portal'} career workspace` }}
              </p>
            </div>
            <div
              class="rounded-2xl bg-white/15 backdrop-blur-md border border-white/25 px-4 py-3 text-xs"
            >
              <span class="block text-white/75 uppercase tracking-wider font-bold"
                >Member Account</span
              >
              <span class="text-sm font-bold text-white">{{ employee?.email || 'Candidate' }}</span>
            </div>
          </div>

          <nav v-if="showSidebar" class="flex flex-wrap gap-2 pt-2 border-t border-white/15">
            <NuxtLink
              v-for="link in employeeLinks"
              :key="link.to"
              :to="link.to"
              class="px-4 py-2 rounded-full text-xs font-bold transition"
              :class="
                isActive(link.to)
                  ? 'bg-white text-slate-950 shadow-sm'
                  : 'bg-white/15 text-white hover:bg-white/25'
              "
            >
              {{ link.label }}
            </NuxtLink>
          </nav>
        </div>

        <div class="space-y-6 min-w-0">
          <slot :profile="profile" :card-class="cardClass" :is-dark="false" />
        </div>
      </template>

      <!-- MODE 2: BRUTALIST BLOCKS (Bold) -->
      <template v-else-if="effectiveMode === 'brutalist-blocks'">
        <div
          v-if="showHeaderCard || showSidebar"
          class="bg-slate-950 text-white border-4 border-slate-950 p-6 md:p-7 shadow-[8px_8px_0px_0px_rgb(var(--color-primary-600))] space-y-5"
        >
          <div
            v-if="showHeaderCard"
            class="flex flex-col lg:flex-row lg:items-end justify-between gap-4"
          >
            <div>
              <span
                class="inline-block bg-amber-300 text-slate-950 px-2.5 py-0.5 text-xs font-black uppercase tracking-widest"
              >
                {{ headingText || 'CANDIDATE HUB' }}
              </span>
              <h1
                class="mt-2 text-3xl sm:text-4xl font-black uppercase text-white"
                :style="headingStyle"
              >
                {{ employee?.fullname || 'Candidate Workspace' }}
              </h1>
              <p class="mt-1 text-sm font-medium text-slate-300" :style="subheadingStyle">
                {{ subheadingText || `${company?.name || 'Portal'} member dashboard` }}
              </p>
            </div>
            <div
              class="bg-amber-300 text-slate-950 border-4 border-white px-4 py-2 text-xs font-black uppercase"
            >
              {{ employee?.email || 'MEMBER' }}
            </div>
          </div>

          <nav
            v-if="showSidebar"
            class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5 pt-2"
          >
            <NuxtLink
              v-for="link in employeeLinks"
              :key="link.to"
              :to="link.to"
              class="px-3 py-2.5 text-center border-2 text-xs font-black uppercase tracking-wider transition"
              :class="
                isActive(link.to)
                  ? 'bg-amber-300 text-slate-950 border-white'
                  : 'bg-slate-900 text-white border-slate-700 hover:border-amber-300 hover:text-amber-300'
              "
            >
              {{ link.label }}
            </NuxtLink>
          </nav>
        </div>

        <div class="space-y-6 min-w-0">
          <slot :profile="profile" :card-class="cardClass" :is-dark="false" />
        </div>
      </template>

      <!-- MODE 3: ENTERPRISE TABS (Corporate) -->
      <template v-else-if="effectiveMode === 'enterprise-tabs'">
        <div
          v-if="showHeaderCard || showSidebar"
          class="bg-white border border-slate-300 border-t-4 border-t-primary-700 rounded-xs"
        >
          <div
            v-if="showHeaderCard"
            class="p-6 flex flex-wrap items-center justify-between gap-4 border-b border-slate-200"
          >
            <div>
              <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-primary-700">
                {{ headingText || 'Enterprise Candidate Record' }}
              </p>
              <h1 class="text-2xl font-bold text-slate-950 mt-0.5" :style="headingStyle">
                {{ employee?.fullname || 'Candidate Portal' }}
              </h1>
              <p class="text-xs text-slate-500 mt-0.5" :style="subheadingStyle">
                {{ subheadingText || `${company?.name || 'Portal'} • ${employee?.email || ''}` }}
              </p>
            </div>
            <span
              class="px-3 py-1 border border-slate-300 bg-slate-50 font-mono text-xs font-bold text-slate-700"
            >
              {{ employee?.email || 'VERIFIED' }}
            </span>
          </div>
          <nav v-if="showSidebar" class="px-4 flex flex-wrap gap-1 bg-slate-50">
            <NuxtLink
              v-for="link in employeeLinks"
              :key="link.to"
              :to="link.to"
              class="px-4 py-3 text-xs transition"
              :class="isActive(link.to) ? profile.navActiveClass : profile.navInactiveClass"
            >
              {{ link.label }}
            </NuxtLink>
          </nav>
        </div>

        <div class="space-y-6 min-w-0">
          <slot :profile="profile" :card-class="cardClass" :is-dark="false" />
        </div>
      </template>

      <!-- MODE 4: FLOATING TOPBAR (Light Glass) -->
      <template v-else-if="effectiveMode === 'floating-topbar'">
        <div
          v-if="showHeaderCard || showSidebar"
          class="bg-white/85 backdrop-blur-xl border border-white ring-1 ring-slate-200/70 rounded-3xl p-6 shadow-sm flex flex-col gap-4"
        >
          <div v-if="showHeaderCard" class="flex flex-wrap items-center justify-between gap-4">
            <div class="space-y-1">
              <span :class="profile.kickerClass">{{ headingText || 'Personal Workspace' }}</span>
              <h1 class="text-2xl sm:text-3xl font-semibold text-slate-800" :style="headingStyle">
                {{ employee?.fullname || 'Welcome Back' }}
              </h1>
              <p class="text-sm text-slate-500" :style="subheadingStyle">
                {{ subheadingText || `${company?.name || 'Portal'} career space` }}
              </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
              <NuxtLink
                to="/jobs"
                class="hidden sm:inline-flex items-center gap-2 px-3.5 py-2 rounded-full border border-slate-200/80 bg-white/90 text-xs text-slate-500 hover:border-primary-300 hover:text-primary-600 transition"
              >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                  />
                </svg>
                <span>Browse Jobs</span>
                <kbd
                  class="px-1.5 py-0.5 text-[10px] rounded bg-slate-100 text-slate-500 font-mono"
                >
                  &#8984;K
                </kbd>
              </NuxtLink>
              <NuxtLink
                to="/employee/profile"
                class="px-4 py-2 text-xs"
                :class="profile.primaryBtnClass"
              >
                Edit Profile
              </NuxtLink>
            </div>
          </div>
          <nav
            v-if="showSidebar"
            class="flex flex-wrap gap-2 bg-sky-50/70 p-1.5 rounded-full border border-sky-100 w-full"
          >
            <NuxtLink
              v-for="link in employeeLinks"
              :key="link.to"
              :to="link.to"
              class="px-4 py-2 text-xs transition"
              :class="
                isActive(link.to)
                  ? profile.navActiveClass
                  : 'text-slate-600 hover:text-primary-600 rounded-full font-medium'
              "
            >
              {{ link.label }}
            </NuxtLink>
          </nav>
        </div>

        <div class="space-y-6 min-w-0">
          <slot :profile="profile" :card-class="cardClass" :is-dark="false" />
        </div>
      </template>

      <!-- MODE 5: SIDEBAR / RAIL LAYOUTS (Sidebar Flush Top Beside Header Card + Content) -->
      <template v-else>
        <!-- Mobile Horizontal Nav Pills -->
        <nav v-if="showSidebar" class="flex lg:hidden gap-2 overflow-x-auto pb-1">
          <NuxtLink
            v-for="link in employeeLinks"
            :key="link.to"
            :to="link.to"
            class="px-3.5 py-2 text-xs whitespace-nowrap shrink-0 transition"
            :class="isActive(link.to) ? profile.navActiveClass : profile.outlineBtnClass"
          >
            {{ link.label }}
          </NuxtLink>
        </nav>

        <!-- Rail + Main Grid (minmax(0,1fr) ensures header card and dashboard grid align cleanly) -->
        <div
          class="grid gap-6 items-start"
          :class="
            !showSidebar || resolvedSidebarPos === 'top'
              ? 'grid-cols-1'
              : resolvedSidebarPos === 'right'
                ? 'lg:grid-cols-[minmax(0,1fr)_250px]'
                : effectiveMode === 'compact-rail'
                  ? 'lg:grid-cols-[210px_minmax(0,1fr)]'
                  : 'lg:grid-cols-[250px_minmax(0,1fr)]'
          "
        >
          <aside
            v-if="showSidebar && resolvedSidebarPos !== 'top'"
            class="hidden lg:block p-4 space-y-4 h-fit"
            :class="[asideSurfaceClass, resolvedSidebarPos === 'right' ? 'lg:order-2' : '']"
          >
            <p
              class="text-[11px] font-bold uppercase tracking-wider px-2 pb-2.5 border-b"
              :class="
                effectiveMode === 'executive-dock'
                  ? 'border-slate-800 text-primary-400'
                  : [profile.dividerClass, profile.mutedTextClass]
              "
            >
              Candidate Menu
            </p>
            <nav class="flex flex-col gap-1.5">
              <NuxtLink
                v-for="link in employeeLinks"
                :key="link.to"
                :to="link.to"
                class="px-3 py-2 text-xs transition"
                :class="
                  isActive(link.to)
                    ? profile.navActiveClass
                    : effectiveMode === 'executive-dock'
                      ? 'text-slate-300 hover:bg-slate-800 hover:text-white rounded-r-lg font-medium'
                      : profile.navInactiveClass
                "
              >
                {{ link.label }}
              </NuxtLink>
            </nav>

            <div
              v-if="employee?.mobile_number || company?.website"
              class="pt-3 border-t text-xs space-y-1.5 px-2"
              :class="
                effectiveMode === 'executive-dock'
                  ? 'border-slate-800 text-slate-400'
                  : [profile.dividerClass, profile.mutedTextClass]
              "
            >
              <p v-if="employee?.mobile_number">
                Mobile:
                <strong
                  :class="
                    effectiveMode === 'executive-dock' ? 'text-slate-200' : profile.headingClass
                  "
                  >{{ employee.mobile_number }}</strong
                >
              </p>
              <p v-if="company?.website" class="truncate">
                Portal:
                <strong
                  :class="
                    effectiveMode === 'executive-dock' ? 'text-slate-200' : profile.headingClass
                  "
                  >{{ company.website }}</strong
                >
              </p>
            </div>
          </aside>

          <!-- Main Column: Welcome Header Card + Aligned Content Cards -->
          <div class="space-y-6 min-w-0">
            <template v-if="showHeaderCard">
              <div
                v-if="effectiveMode === 'obsidian-command'"
                class="relative overflow-hidden rounded-2xl bg-slate-900 border border-slate-800 p-6 md:p-7 shadow-2xl"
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
                      {{ headingText || 'CANDIDATE CONSOLE' }}
                    </span>
                    <h1
                      class="mt-2 text-2xl sm:text-3xl font-bold text-white"
                      :style="headingStyle"
                    >
                      {{ employee?.fullname || 'Candidate Workspace' }}
                    </h1>
                    <p class="mt-1 text-sm text-slate-400" :style="subheadingStyle">
                      {{ subheadingText || `${company?.name || 'Portal'} active career console` }}
                    </p>
                  </div>
                  <div class="rounded-xl bg-slate-950 border border-slate-800 px-4 py-2.5 text-xs">
                    <span class="block font-mono text-slate-400 uppercase">Session</span>
                    <span class="font-semibold text-white">{{
                      employee?.email || 'Authenticated'
                    }}</span>
                  </div>
                </div>
              </div>

              <div
                v-else-if="effectiveMode === 'editorial-masthead'"
                class="bg-stone-900 text-stone-50 border-b-4 border-primary-700 rounded-md p-6 md:p-7 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between"
              >
                <div>
                  <p class="text-xs font-serif italic text-primary-300">
                    {{ headingText || 'Member Folio' }}
                  </p>
                  <h1 class="mt-1.5 text-3xl font-serif font-bold text-white" :style="headingStyle">
                    {{ employee?.fullname || 'Candidate Folio' }}
                  </h1>
                  <p class="mt-1 text-sm text-stone-300" :style="subheadingStyle">
                    {{ subheadingText || `${company?.name || 'Portal'} member dashboard` }}
                  </p>
                </div>
                <div class="border border-stone-700 rounded px-4 py-2 text-xs">
                  <span class="text-stone-400 block">Registered Email</span>
                  <span class="font-semibold text-stone-100">{{ employee?.email }}</span>
                </div>
              </div>

              <div
                v-else-if="effectiveMode === 'compact-rail'"
                class="bg-white border border-zinc-200 rounded-2xl p-5 flex flex-wrap items-center justify-between gap-4"
              >
                <div class="space-y-0.5">
                  <span :class="profile.kickerClass">{{ headingText || 'Candidate App' }}</span>
                  <h1
                    class="text-2xl font-extrabold tracking-tight text-zinc-950"
                    :style="headingStyle"
                  >
                    {{ employee?.fullname || 'Workspace' }}
                  </h1>
                  <p class="text-xs text-zinc-500" :style="subheadingStyle">
                    {{ subheadingText || `${company?.name || 'Portal'} active account` }}
                  </p>
                </div>
                <span :class="profile.codeChipClass">{{ employee?.email || 'MEMBER' }}</span>
              </div>

              <div
                v-else-if="effectiveMode === 'executive-dock'"
                class="bg-white border border-slate-200 border-l-4 border-l-primary-600 rounded-lg p-6 shadow-xs flex flex-wrap items-center justify-between gap-4"
              >
                <div>
                  <span :class="profile.kickerClass">{{
                    headingText || 'Candidate Executive View'
                  }}</span>
                  <h1
                    class="text-2xl sm:text-3xl mt-1"
                    :class="profile.headingClass"
                    :style="headingStyle"
                  >
                    {{ employee?.fullname || 'Welcome Back' }}
                  </h1>
                  <p
                    class="text-sm mt-0.5"
                    :class="profile.mutedTextClass"
                    :style="subheadingStyle"
                  >
                    {{ subheadingText || `${company?.name || 'Portal'} career management` }}
                  </p>
                </div>
                <div :class="profile.subPanelClass" class="px-4 py-2.5 text-xs">
                  <span class="block text-[10px] font-bold uppercase text-slate-400">Account</span>
                  <strong class="text-slate-800">{{ employee?.email }}</strong>
                </div>
              </div>

              <div
                v-else
                class="rounded-2xl bg-gradient-to-r from-primary-700 via-primary-800 to-secondary-800 p-6 sm:p-7 text-white shadow-lg flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between"
              >
                <div>
                  <p class="text-xs font-semibold uppercase tracking-[0.2em] text-white/75">
                    {{ headingText || 'Candidate Workspace' }}
                  </p>
                  <h1 class="mt-2 text-2xl sm:text-3xl font-bold" :style="headingStyle">
                    {{ employee?.fullname || 'Welcome Back' }}
                  </h1>
                  <p class="mt-1 text-sm text-white/80" :style="subheadingStyle">
                    {{ subheadingText || `${company?.name || 'Portal'} career workspace` }}
                  </p>
                </div>
                <div class="rounded-xl bg-white/10 px-4 py-2.5 text-sm">
                  <span class="text-xs text-white/70 block">Account</span>
                  <span class="font-medium">{{
                    employee?.email || 'Authenticated Candidate'
                  }}</span>
                </div>
              </div>
            </template>

            <nav
              v-if="showSidebar && resolvedSidebarPos === 'top'"
              class="hidden lg:flex flex-wrap gap-2 p-2"
              :class="cardClass"
            >
              <NuxtLink
                v-for="link in employeeLinks"
                :key="link.to"
                :to="link.to"
                class="px-3.5 py-2 text-xs transition"
                :class="isActive(link.to) ? profile.navActiveClass : profile.navInactiveClass"
              >
                {{ link.label }}
              </NuxtLink>
            </nav>

            <slot :profile="profile" :card-class="cardClass" :is-dark="profile.isDark" />
          </div>
        </div>
      </template>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { getCardVariantClass, getThemeProfile, normalizeThemeSlug } from '~/utils/themeTokens';

interface Props {
  themeSlug?: string | null;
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
  company: null,
  employee: null,
});

const route = useRoute();
const {
  isVisible,
  headingText,
  subheadingText,
  containerStyle,
  containerClass,
  headingStyle,
  subheadingStyle,
  resolvedThemeSlug,
  rawSidebarPosition,
  sidebarPosition,
  cardStyle,
  navStyle,
  isSectionShown,
} = useComponentSettings('employee-dashboard', {
  heading_text: 'Candidate Workspace',
  subheading_text: 'Manage your applications, saved jobs, interviews, and resume profile.',
});

const showHeaderCard = computed(() => isSectionShown('show_header_card', true));
const showSidebar = computed(() => isSectionShown('show_sidebar', true));

const effectiveSlug = computed(() =>
  normalizeThemeSlug(props.themeSlug || resolvedThemeSlug.value),
);
const profile = computed(() => getThemeProfile(effectiveSlug.value));
const cardClass = computed(() => getCardVariantClass(cardStyle.value, effectiveSlug.value));

const resolvedSidebarPos = computed<'left' | 'right' | 'top'>(() => {
  if (rawSidebarPosition.value) return rawSidebarPosition.value;
  if (effectiveSlug.value === 'professional') return 'right';
  return sidebarPosition.value;
});

const effectiveMode = computed(() => {
  if (navStyle.value === 'tabs' || sidebarPosition.value === 'top') {
    if (effectiveSlug.value === 'bold') return 'brutalist-blocks';
    if (effectiveSlug.value === 'creative') return 'studio-tabs';
    if (effectiveSlug.value === 'light-theme') return 'floating-topbar';
    return 'enterprise-tabs';
  }
  return profile.value.workspaceNavMode;
});

const asideSurfaceClass = computed(() => {
  if (effectiveMode.value === 'executive-dock') {
    return 'bg-slate-900 text-slate-200 rounded-lg border border-slate-800 shadow-lg';
  }
  return cardClass.value;
});

const employeeLinks = computed(() => {
  const links = [
    { label: 'Overview', to: '/employee/dashboard' },
    { label: 'Edit Profile', to: '/employee/profile' },
    { label: 'Resume Builder', to: '/employee/resume-builder' },
    { label: 'Resume Sharing & Privacy', to: '/employee/resume-sharing' },
    { label: 'Browse Jobs', to: '/jobs' },
    { label: 'Messages', to: '/chat' },
  ];
  if (props.employee?.public_slug && props.employee?.is_public_profile) {
    links.push({ label: 'Public @Profile', to: `/@${props.employee.public_slug}` });
  }
  return links;
});

const isActive = (to: string) => route.path === to;
</script>
