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
      <!-- 1. CREATIVE THEME: Gradient Studio Header Banner -->
      <template v-if="effectiveMode === 'studio-tabs'">
        <div
          v-if="showHeaderCard"
          class="relative overflow-hidden rounded-[2rem] bg-gradient-to-br from-primary-600 via-secondary-600 to-slate-900 text-white p-6 md:p-8 shadow-xl"
          :class="cardFrameClass"
          :style="cardSurfaceStyle"
        >
          <div class="flex flex-wrap items-center justify-between gap-4">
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
        </div>
      </template>

      <!-- 2. BOLD THEME: Brutalist Stamped Banner -->
      <template v-else-if="effectiveMode === 'brutalist-blocks'">
        <div
          v-if="showHeaderCard"
          class="bg-amber-300 border-4 border-slate-950 p-6 shadow-[8px_8px_0px_0px_rgba(15,23,42,1)]"
          :class="cardFrameClass"
          :style="cardSurfaceStyle"
        >
          <div class="flex flex-wrap items-center justify-between gap-4">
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
        </div>
      </template>

      <!-- 3. CORPORATE THEME: Top-Ruled Formal Enterprise Masthead -->
      <template v-else-if="effectiveMode === 'enterprise-tabs'">
        <div
          v-if="showHeaderCard"
          class="bg-white border border-slate-300 border-t-4 border-t-primary-700 rounded-xs p-5 sm:p-6 flex flex-wrap items-center justify-between gap-4"
          :class="cardFrameClass"
          :style="cardSurfaceStyle"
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
      </template>

      <!-- 4. LIGHT THEME: Floating Frosted Banner -->
      <template v-else-if="effectiveMode === 'floating-topbar'">
        <div
          v-if="showHeaderCard"
          class="bg-white/85 backdrop-blur-xl border border-white ring-1 ring-slate-200/70 rounded-3xl p-6 shadow-sm flex flex-wrap items-center justify-between gap-4"
          :class="cardFrameClass"
          :style="cardSurfaceStyle"
        >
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
              to="/employer/jobs/create"
              class="px-5 py-2 text-xs"
              :class="profile.primaryBtnClass"
            >
              + Post Job
            </NuxtLink>
          </div>
        </div>
      </template>

      <!-- 5. DARK / CLASSIC / MODERN / PROFESSIONAL / DEFAULT WELCOME CARDS -->
      <template v-else>
        <div
          v-if="showHeaderCard"
          class="p-5 sm:p-6 flex flex-wrap items-center justify-between gap-4 relative overflow-hidden"
          :class="headerBannerClass"
          :style="cardSurfaceStyle"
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
              <span :class="profile.kickerClass">{{ headingText || 'Employer Workspace' }}</span>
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
      </template>

      <div class="space-y-6 min-w-0">
        <slot
          :profile="profile"
          :card-class="cardClass"
          :card-surface-style="cardSurfaceStyle"
          :input-class="inputClass"
          :select-class="selectClass"
          :textarea-class="textareaClass"
          :button-class="buttonClass"
          :is-dark="isDark"
        />
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue';

interface Props {
  pageTitle?: string;
  pageSubtitle?: string;
}

const props = defineProps<Props>();

const { employer } = useEmployerAuth();

const {
  settings,
  isVisible,
  headingText,
  containerStyle,
  headingStyle,
  subheadingStyle,
  profile,
  cardClass,
  cardSurfaceStyle,
  cardFrameClass,
  inputClass,
  selectClass,
  textareaClass,
  buttonClass,
  containerClass,
  sectionFrameClass,
  sidebarPosition,
  navStyle,
  isDark,
  isSectionShown,
} = useResolvedSectionTheme('employer-dashboard', {
  heading_text: 'Employer Workspace',
});

const showHeaderCard = computed(() => isSectionShown('show_header_card', true));

const dashboardSpacingClass = computed(() => {
  const s = settings.value?.spacing;
  if (s === 'compact') return 'py-3 md:py-4';
  if (s === 'spacious') return 'py-14 md:py-20';
  return 'py-6 md:py-8';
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
</script>
