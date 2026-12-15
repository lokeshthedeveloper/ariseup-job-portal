<template>
  <section
    v-if="isVisible"
    :class="[profile.pageBgClass, 'py-8 md:py-10 min-h-[78vh]', profile.fontClass]"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-6']">
      <!-- 1. CREATIVE THEME: Gradient Studio Header + Top Pill Tabs -->
      <template v-if="effectiveMode === 'studio-tabs'">
        <div
          v-if="showHeaderCard || showSidebar"
          class="relative overflow-hidden rounded-[2rem] bg-gradient-to-br from-primary-600 via-secondary-600 to-slate-900 text-white p-6 md:p-8 shadow-xl space-y-5"
        >
          <div v-if="showHeaderCard" class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-4 min-w-0">
              <img
                v-if="employer?.logo_url"
                :src="employer.logo_url"
                :alt="employer.company_name || employer.fullname"
                class="w-14 h-14 rounded-2xl object-cover bg-white p-1 border-2 border-white/30 shrink-0"
              />
              <div
                v-else
                class="w-14 h-14 rounded-2xl bg-white/20 border border-white/30 font-extrabold text-lg flex items-center justify-center shrink-0"
              >
                {{ employerInitials }}
              </div>
              <div class="min-w-0">
                <span
                  class="inline-flex px-3 py-0.5 rounded-full bg-white/15 text-[11px] font-extrabold uppercase tracking-wider"
                >
                  {{ headingText || 'Recruiter Studio' }}
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold mt-1 truncate" :style="headingStyle">
                  {{ displayTitle }}
                </h1>
                <p class="text-xs sm:text-sm text-white/85 truncate" :style="subheadingStyle">
                  {{ displaySubtitle }}
                </p>
              </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
              <NuxtLink
                to="/employer/candidates"
                class="px-4 py-2 rounded-full bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-xs transition"
              >
                Review ATS
              </NuxtLink>
              <NuxtLink
                to="/employer/jobs/create"
                class="px-5 py-2.5 rounded-full bg-white text-slate-950 hover:bg-primary-50 text-xs font-extrabold shadow-md transition shrink-0"
              >
                + Post Job
              </NuxtLink>
            </div>
          </div>

          <nav v-if="showSidebar" class="flex flex-wrap gap-2 pt-3 border-t border-white/15">
            <NuxtLink
              v-for="link in employerLinks"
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
          <slot
            :profile="profile"
            :card-class="cardClass"
            :input-class="inputClass"
            :select-class="selectClass"
            :textarea-class="textareaClass"
            :button-class="buttonClass"
            :is-dark="isDark"
          />
        </div>
      </template>

      <!-- 2. BOLD THEME: Brutalist Stamped Poster + Block Grid Toolbar -->
      <template v-else-if="effectiveMode === 'brutalist-blocks'">
        <div
          v-if="showHeaderCard || showSidebar"
          class="bg-amber-300 border-4 border-slate-950 p-6 shadow-[8px_8px_0px_0px_rgba(15,23,42,1)] space-y-5"
        >
          <div v-if="showHeaderCard" class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-4 min-w-0">
              <img
                v-if="employer?.logo_url"
                :src="employer.logo_url"
                :alt="employer.company_name || employer.fullname"
                class="w-12 h-12 rounded-none object-cover bg-white border-4 border-slate-950 shrink-0"
              />
              <div
                v-else
                class="w-12 h-12 rounded-none bg-slate-950 text-amber-300 font-black text-base flex items-center justify-center shrink-0"
              >
                {{ employerInitials }}
              </div>
              <div class="min-w-0">
                <span
                  class="inline-block bg-slate-950 text-amber-300 px-2 py-0.5 text-[10px] font-black uppercase tracking-widest"
                >
                  {{ headingText || 'EMPLOYER HQ' }}
                </span>
                <h1
                  class="text-2xl sm:text-3xl font-black uppercase text-slate-950 truncate mt-1"
                  :style="headingStyle"
                >
                  {{ displayTitle }}
                </h1>
                <p class="text-xs font-bold text-slate-900 truncate" :style="subheadingStyle">
                  {{ displaySubtitle }}
                </p>
              </div>
            </div>
            <NuxtLink
              to="/employer/jobs/create"
              class="px-5 py-2.5 text-xs"
              :class="profile.primaryBtnClass"
            >
              + NEW JOB
            </NuxtLink>
          </div>

          <nav v-if="showSidebar" class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-2">
            <NuxtLink
              v-for="link in employerLinks"
              :key="link.to"
              :to="link.to"
              class="px-3 py-2 text-center transition"
              :class="isActive(link.to) ? profile.tabActiveClass : profile.navInactiveClass"
            >
              {{ link.label }}
            </NuxtLink>
          </nav>
        </div>

        <div class="space-y-6 min-w-0">
          <slot
            :profile="profile"
            :card-class="cardClass"
            :input-class="inputClass"
            :select-class="selectClass"
            :textarea-class="textareaClass"
            :button-class="buttonClass"
            :is-dark="isDark"
          />
        </div>
      </template>

      <!-- 3. CORPORATE THEME: Top-Ruled Formal Enterprise Masthead + Tab Bar -->
      <template v-else-if="effectiveMode === 'enterprise-tabs'">
        <div
          v-if="showHeaderCard || showSidebar"
          class="bg-white border border-slate-300 border-t-4 border-t-primary-700 rounded-xs"
        >
          <div
            v-if="showHeaderCard"
            class="p-5 sm:p-6 flex flex-wrap items-center justify-between gap-4 border-b border-slate-200"
          >
            <div class="flex items-center gap-4 min-w-0">
              <img
                v-if="employer?.logo_url"
                :src="employer.logo_url"
                :alt="employer.company_name || employer.fullname"
                class="w-11 h-11 rounded-xs object-cover border border-slate-300 shrink-0"
              />
              <div
                v-else
                class="w-11 h-11 rounded-xs bg-slate-900 text-white font-bold text-sm flex items-center justify-center shrink-0"
              >
                {{ employerInitials }}
              </div>
              <div class="min-w-0">
                <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-primary-700">
                  {{ headingText || 'Enterprise Hiring Desk' }}
                </p>
                <h1
                  class="text-xl sm:text-2xl font-bold text-slate-950 truncate"
                  :style="headingStyle"
                >
                  {{ displayTitle }}
                </h1>
                <p class="text-xs text-slate-500 truncate" :style="subheadingStyle">
                  {{ displaySubtitle }}
                </p>
              </div>
            </div>
            <NuxtLink
              to="/employer/jobs/create"
              class="px-4 py-2 text-xs"
              :class="profile.primaryBtnClass"
            >
              + Post Requisition
            </NuxtLink>
          </div>
          <nav v-if="showSidebar" class="px-4 flex flex-wrap gap-1 bg-slate-50 overflow-x-auto">
            <NuxtLink
              v-for="link in employerLinks"
              :key="link.to"
              :to="link.to"
              class="px-4 py-3 whitespace-nowrap transition"
              :class="isActive(link.to) ? profile.navActiveClass : profile.navInactiveClass"
            >
              {{ link.label }}
            </NuxtLink>
          </nav>
        </div>

        <div class="space-y-6 min-w-0">
          <slot
            :profile="profile"
            :card-class="cardClass"
            :input-class="inputClass"
            :select-class="selectClass"
            :textarea-class="textareaClass"
            :button-class="buttonClass"
            :is-dark="isDark"
          />
        </div>
      </template>

      <!-- 4. LIGHT THEME: Floating Frosted Top Pill Workspace Bar -->
      <template v-else-if="effectiveMode === 'floating-topbar'">
        <div
          v-if="showHeaderCard || showSidebar"
          class="bg-white/85 backdrop-blur-xl border border-white ring-1 ring-slate-200/70 rounded-3xl p-6 shadow-sm space-y-4"
        >
          <div v-if="showHeaderCard" class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-4 min-w-0">
              <img
                v-if="employer?.logo_url"
                :src="employer.logo_url"
                :alt="employer.company_name || employer.fullname"
                class="w-12 h-12 rounded-2xl object-cover border border-sky-100 shrink-0"
              />
              <div
                v-else
                class="w-12 h-12 rounded-2xl bg-sky-50 border border-sky-100 text-primary-600 font-bold text-sm flex items-center justify-center shrink-0"
              >
                {{ employerInitials }}
              </div>
              <div class="min-w-0">
                <span :class="profile.kickerClass">{{ headingText || 'Recruiting Hub' }}</span>
                <h1 class="text-2xl font-semibold text-slate-800 truncate" :style="headingStyle">
                  {{ displayTitle }}
                </h1>
                <p class="text-xs text-slate-500 truncate" :style="subheadingStyle">
                  {{ displaySubtitle }}
                </p>
              </div>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
              <NuxtLink
                to="/employer/jobs"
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
                <span>Quick Find</span>
                <kbd
                  class="px-1.5 py-0.5 text-[10px] rounded bg-slate-100 text-slate-500 font-mono"
                >
                  &#8984;K
                </kbd>
              </NuxtLink>
              <NuxtLink
                to="/employer/jobs/create"
                class="px-5 py-2 text-xs"
                :class="profile.primaryBtnClass"
              >
                + Post Job
              </NuxtLink>
            </div>
          </div>

          <nav
            v-if="showSidebar"
            class="flex flex-wrap gap-2 bg-sky-50/70 p-1.5 rounded-full border border-sky-100"
          >
            <NuxtLink
              v-for="link in employerLinks"
              :key="link.to"
              :to="link.to"
              class="px-4 py-1.5 text-xs transition"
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
          <slot
            :profile="profile"
            :card-class="cardClass"
            :input-class="inputClass"
            :select-class="selectClass"
            :textarea-class="textareaClass"
            :button-class="buttonClass"
            :is-dark="isDark"
          />
        </div>
      </template>

      <!-- 5. RAIL / DOCK WORKSPACES (Sidebar Aligned Top-to-Bottom Beside Header Card + Content!) -->
      <template v-else>
        <!-- Mobile & Tablet Navigation Bar -->
        <nav v-if="showSidebar" class="flex lg:hidden gap-2 overflow-x-auto pb-1">
          <NuxtLink
            v-for="link in employerLinks"
            :key="link.to"
            :to="link.to"
            class="px-3.5 py-2 text-xs whitespace-nowrap shrink-0 transition"
            :class="isActive(link.to) ? profile.navActiveClass : profile.outlineBtnClass"
          >
            {{ link.label }}
          </NuxtLink>
        </nav>

        <!-- Rail + Main Grid (minmax(0,1fr) keeps right edges pixel-aligned with cards below!) -->
        <div
          class="grid gap-6 items-start"
          :class="
            !showSidebar || resolvedSidebarPos === 'top'
              ? 'grid-cols-1'
              : resolvedSidebarPos === 'right'
                ? isRailCollapsed
                  ? 'lg:grid-cols-[minmax(0,1fr)_74px]'
                  : 'lg:grid-cols-[minmax(0,1fr)_240px]'
                : isRailCollapsed
                  ? 'lg:grid-cols-[74px_minmax(0,1fr)]'
                  : effectiveMode === 'compact-rail'
                    ? 'lg:grid-cols-[210px_minmax(0,1fr)]'
                    : 'lg:grid-cols-[250px_minmax(0,1fr)]'
          "
        >
          <aside
            v-if="showSidebar && resolvedSidebarPos !== 'top'"
            class="hidden lg:flex flex-col p-3.5 space-y-3 h-fit transition-all duration-200"
            :class="[asideSurfaceClass, resolvedSidebarPos === 'right' ? 'lg:order-2' : '']"
          >
            <div
              class="flex items-center justify-between gap-2 px-2 pb-2.5 border-b"
              :class="
                effectiveMode === 'executive-dock' ? 'border-slate-800' : profile.dividerClass
              "
            >
              <div v-show="!isRailCollapsed" class="flex items-center gap-2 min-w-0">
                <span
                  class="w-6 h-6 rounded-md text-[10px] font-bold flex items-center justify-center shrink-0"
                  :class="profile.badgeClass"
                >
                  {{ employerInitials }}
                </span>
                <span
                  class="text-[11px] font-bold uppercase tracking-wider truncate"
                  :class="
                    effectiveMode === 'executive-dock' ? 'text-primary-400' : profile.mutedTextClass
                  "
                >
                  {{ effectiveMode === 'editorial-masthead' ? 'Folio Index' : 'Workspace' }}
                </span>
              </div>
              <button
                v-if="
                  effectiveMode === 'obsidian-command' ||
                  effectiveMode === 'compact-rail' ||
                  effectiveMode === 'executive-dock' ||
                  effectiveMode === 'left-rail'
                "
                type="button"
                class="p-1.5 rounded-lg text-xs cursor-pointer ml-auto transition"
                :class="
                  effectiveMode === 'obsidian-command' || effectiveMode === 'executive-dock'
                    ? 'bg-slate-800 text-slate-300 hover:text-white'
                    : 'bg-slate-100 text-slate-700 hover:bg-slate-200'
                "
                :title="isRailCollapsed ? 'Expand menu' : 'Collapse menu'"
                @click="railOverride = !isRailCollapsed"
              >
                {{ isRailCollapsed ? '&raquo;' : '&laquo;' }}
              </button>
            </div>

            <nav class="flex flex-col gap-1">
              <NuxtLink
                v-for="link in employerLinks"
                :key="link.to"
                :to="link.to"
                :title="link.label"
                class="flex items-center gap-2.5 px-3 py-2 text-xs transition"
                :class="[
                  isRailCollapsed ? 'justify-center px-2' : '',
                  isActive(link.to)
                    ? profile.navActiveClass
                    : effectiveMode === 'executive-dock'
                      ? 'text-slate-300 hover:bg-slate-800 hover:text-white border-l-4 border-l-transparent rounded-r-lg font-medium'
                      : profile.navInactiveClass,
                ]"
              >
                <span
                  class="w-5 h-5 rounded flex items-center justify-center text-[10px] font-bold shrink-0"
                  :class="
                    isActive(link.to)
                      ? 'bg-white/20 text-current'
                      : effectiveMode === 'obsidian-command' || effectiveMode === 'executive-dock'
                        ? 'bg-slate-800 text-primary-300'
                        : 'bg-slate-100 text-slate-700'
                  "
                >
                  {{ link.short }}
                </span>
                <span v-show="!isRailCollapsed" class="truncate">{{ link.label }}</span>
              </NuxtLink>
            </nav>
          </aside>

          <!-- Main Column: Header Card Flush Top with Sidebar + All Dashboard Content Aligned -->
          <div class="space-y-6 min-w-0">
            <div
              v-if="showHeaderCard"
              class="p-5 sm:p-6 flex flex-wrap items-center justify-between gap-4 relative overflow-hidden"
              :class="headerBannerClass"
            >
              <div
                v-if="effectiveMode === 'obsidian-command'"
                class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-primary-600/20 blur-3xl"
              />
              <div class="relative z-10 flex items-center gap-4 min-w-0">
                <img
                  v-if="employer?.logo_url"
                  :src="employer.logo_url"
                  :alt="employer.company_name || employer.fullname"
                  class="w-12 h-12 rounded-xl object-cover border border-current/15 bg-white shrink-0"
                />
                <div
                  v-else
                  class="w-12 h-12 rounded-xl font-bold text-base flex items-center justify-center shrink-0"
                  :class="profile.badgeClass"
                >
                  {{ employerInitials }}
                </div>
                <div class="min-w-0">
                  <span :class="profile.kickerClass">{{
                    headingText || 'Employer Workspace'
                  }}</span>
                  <h1
                    class="text-xl sm:text-2xl truncate mt-0.5"
                    :class="profile.headingClass"
                    :style="headingStyle"
                  >
                    {{ displayTitle }}
                  </h1>
                  <p
                    class="text-xs sm:text-sm truncate"
                    :class="profile.mutedTextClass"
                    :style="subheadingStyle"
                  >
                    {{ displaySubtitle }}
                  </p>
                </div>
              </div>

              <div class="relative z-10 flex items-center gap-2.5 shrink-0">
                <nav
                  v-if="effectiveMode === 'compact-rail' && showSidebar"
                  class="hidden xl:flex items-center gap-1 rounded-full bg-zinc-100 p-1 mr-2"
                >
                  <NuxtLink
                    v-for="link in employerLinks.slice(0, 5)"
                    :key="link.to"
                    :to="link.to"
                    class="px-3 py-1 rounded-full text-xs font-semibold transition"
                    :class="
                      isActive(link.to)
                        ? 'bg-zinc-950 text-white shadow-2xs'
                        : 'text-zinc-600 hover:text-zinc-950'
                    "
                  >
                    {{ link.label }}
                  </NuxtLink>
                </nav>
                <span v-if="effectiveMode === 'compact-rail'" :class="profile.codeChipClass">
                  {{ (employer?.role_label || 'owner').toUpperCase() }}
                </span>
                <NuxtLink
                  to="/employer/jobs/create"
                  class="px-4 py-2 text-xs font-semibold"
                  :class="buttonClass"
                >
                  + Post Job
                </NuxtLink>
              </div>
            </div>

            <nav
              v-if="showSidebar && resolvedSidebarPos === 'top'"
              class="hidden lg:flex flex-wrap gap-2 p-2"
              :class="cardClass"
            >
              <NuxtLink
                v-for="link in employerLinks"
                :key="link.to"
                :to="link.to"
                class="px-3.5 py-2 text-xs transition"
                :class="isActive(link.to) ? profile.navActiveClass : profile.navInactiveClass"
              >
                {{ link.label }}
              </NuxtLink>
            </nav>

            <slot
              :profile="profile"
              :card-class="cardClass"
              :input-class="inputClass"
              :select-class="selectClass"
              :textarea-class="textareaClass"
              :button-class="buttonClass"
              :is-dark="isDark"
            />
          </div>
        </div>
      </template>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';

interface Props {
  pageTitle?: string;
  pageSubtitle?: string;
}

const props = defineProps<Props>();

const route = useRoute();
const { employer } = useEmployerAuth();

const {
  isVisible,
  headingText,
  containerStyle,
  headingStyle,
  subheadingStyle,
  profile,
  cardClass,
  inputClass,
  selectClass,
  textareaClass,
  buttonClass,
  containerClass,
  rawSidebarPosition,
  sidebarPosition,
  navStyle,
  isDark,
  isSectionShown,
} = useResolvedSectionTheme('employer-dashboard', {
  heading_text: 'Employer Workspace',
});

const showHeaderCard = computed(() => isSectionShown('show_header_card', true));
const showSidebar = computed(() => isSectionShown('show_sidebar', true));

const railOverride = ref<boolean | null>(null);
const isRailCollapsed = computed(() => railOverride.value ?? profile.value.slug === 'modern');

const resolvedSidebarPos = computed<'left' | 'right' | 'top'>(() => {
  if (rawSidebarPosition.value) return rawSidebarPosition.value;
  if (profile.value.slug === 'professional') return 'right';
  return sidebarPosition.value;
});

const effectiveMode = computed(() => {
  if (navStyle.value === 'tabs' || sidebarPosition.value === 'top') {
    if (profile.value.slug === 'bold') return 'brutalist-blocks';
    if (profile.value.slug === 'creative') return 'studio-tabs';
    if (profile.value.slug === 'light-theme') return 'floating-topbar';
    return 'enterprise-tabs';
  }
  return profile.value.workspaceNavMode;
});

const employerInitials = computed(() =>
  (employer.value?.company_name || employer.value?.fullname || 'EM').slice(0, 2).toUpperCase(),
);

const displayTitle = computed(
  () =>
    props.pageTitle ||
    employer.value?.company_name ||
    employer.value?.fullname ||
    'Employer Dashboard',
);

const displaySubtitle = computed(
  () =>
    props.pageSubtitle ||
    `${employer.value?.email || ''} • ${(employer.value?.role_label || 'owner').replace(/_/g, ' ')}`,
);

const headerBannerClass = computed(() => {
  if (effectiveMode.value === 'obsidian-command') {
    return 'rounded-2xl bg-slate-900 border border-slate-800 shadow-2xl';
  }
  if (effectiveMode.value === 'editorial-masthead') {
    return 'bg-white border border-stone-300 border-b-4 border-b-primary-700 rounded-md shadow-2xs';
  }
  return cardClass.value;
});

const asideSurfaceClass = computed(() => {
  if (effectiveMode.value === 'executive-dock') {
    return 'bg-slate-900 text-slate-200 border border-slate-800 rounded-lg shadow-lg';
  }
  return cardClass.value;
});

const employerLinks = computed(() => {
  const links = [
    { label: 'Overview', short: 'OV', to: '/employer/dashboard' },
    { label: '+ Post Job', short: '+', to: '/employer/jobs/create' },
    { label: 'My Jobs', short: 'JB', to: '/employer/jobs' },
    { label: 'Applicants (ATS)', short: 'AT', to: '/employer/candidates' },
    { label: 'Talent Search', short: 'TS', to: '/employer/talent-search' },
    { label: 'Messages', short: 'CH', to: '/chat' },
    { label: 'Company Profile', short: 'CP', to: '/employer/profile' },
  ];
  if (!employer.value?.parent_employer_id) {
    links.splice(5, 0, { label: 'Team', short: 'TM', to: '/employer/team' });
  }
  return links;
});

const isActive = (to: string) => {
  if (
    to === '/employer/jobs' &&
    route.path.startsWith('/employer/jobs/') &&
    route.path.endsWith('/edit')
  ) {
    return true;
  }
  return route.path === to;
};
</script>
