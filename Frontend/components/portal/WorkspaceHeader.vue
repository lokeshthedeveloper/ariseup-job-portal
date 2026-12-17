<template>
  <header
    class="sticky top-0 z-50 transition-all"
    :class="headerShellClass"
    :style="containerStyle"
  >
    <!-- Row 1: Separate Persona Top Bar -->
    <div :class="containerClass" class="py-3">
      <div class="flex items-center justify-between gap-4">
        <div class="flex items-center gap-3 min-w-0">
          <PortalLogo
            :to="dashboardHomePath"
            :logo-size="globalLogoSize"
            :badge-class="logoBadgeClass"
          />
          <div class="hidden sm:block min-w-0">
            <div class="flex items-center gap-2">
              <span class="text-sm font-bold truncate" :class="titleTextClass">
                {{ companyName }}
              </span>
              <span
                class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider shrink-0"
                :class="personaBadgeClass"
              >
                {{ personaLabel }}
              </span>
            </div>
            <p class="text-[11px] truncate" :class="mutedTextClass">
              {{ personaSubtitle }}
            </p>
          </div>
        </div>

        <form
          v-if="persona === 'employee'"
          class="hidden xl:flex items-center flex-1 max-w-sm mx-4"
          @submit.prevent="submitJobSearch"
        >
          <div class="relative w-full flex items-center">
            <input
              v-model="jobSearchQuery"
              type="text"
              placeholder="Search jobs here..."
              class="w-full pl-4 pr-11 py-2 text-xs outline-none border transition"
              :class="searchInputClass"
            />
            <button
              type="submit"
              aria-label="Search Jobs"
              class="absolute right-1.5 w-7 h-7 flex items-center justify-center transition cursor-pointer"
              :class="searchSubmitClass"
            >
              <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2.5"
                  d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                />
              </svg>
            </button>
          </div>
        </form>

        <div class="flex items-center gap-2.5 shrink-0">
          <NuxtLink
            :to="primaryAction.to"
            class="hidden md:inline-flex items-center px-3.5 py-2 text-xs font-semibold transition"
            :class="buttonClass"
          >
            {{ primaryAction.label }}
          </NuxtLink>

          <NuxtLink
            to="/"
            class="hidden sm:inline-flex items-center px-3 py-2 text-xs font-medium transition"
            :class="publicLinkClass"
          >
            Public Site
          </NuxtLink>

          <!-- Authenticated Persona Account Menu -->
          <div class="relative">
            <button
              type="button"
              class="flex items-center gap-2 px-3 py-1.5 text-xs sm:text-sm font-semibold border transition cursor-pointer"
              :class="accountBtnClass"
              @click="accountMenuOpen = !accountMenuOpen"
            >
              <span
                class="w-6 h-6 rounded-full flex items-center justify-center text-[10px] font-bold shrink-0"
                :class="avatarBadgeClass"
              >
                {{ userInitials }}
              </span>
              <span class="hidden sm:inline truncate max-w-[140px]">{{ displayName }}</span>
              <svg
                class="w-3.5 h-3.5 opacity-75 shrink-0"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M19 9l-7 7-7-7"
                />
              </svg>
            </button>

            <div
              v-show="accountMenuOpen"
              class="absolute right-0 mt-1.5 w-60 shadow-xl py-1.5 z-50 border"
              :class="profile.dropdownSurfaceClass"
              @mouseleave="accountMenuOpen = false"
            >
              <div class="px-4 py-2 border-b text-xs space-y-0.5" :class="profile.dividerClass">
                <p class="font-bold truncate" :class="profile.headingClass">{{ displayName }}</p>
                <p class="truncate" :class="profile.mutedTextClass">{{ displayEmail }}</p>
              </div>
              <NuxtLink
                v-for="item in accountMenuLinks"
                :key="item.to"
                :to="item.to"
                class="block px-4 py-2 text-xs sm:text-sm transition"
                :class="dropdownItemClass"
                @click="accountMenuOpen = false"
              >
                {{ item.label }}
              </NuxtLink>
              <div class="my-1 border-t" :class="profile.dividerClass" />
              <button
                type="button"
                :disabled="loggingOut"
                class="w-full text-left block px-4 py-2 text-xs sm:text-sm transition cursor-pointer disabled:opacity-50"
                :class="
                  profile.isDark
                    ? 'text-rose-400 hover:bg-rose-950/60'
                    : 'text-rose-600 hover:bg-rose-50'
                "
                @click="handleLogout"
              >
                {{ loggingOut ? 'Signing Out...' : 'Log Out' }}
              </button>
            </div>
          </div>

          <button
            v-if="showSidebar"
            type="button"
            class="lg:hidden p-2 rounded-lg cursor-pointer"
            :class="mobileToggleClass"
            aria-label="Toggle Workspace Navigation"
            @click="mobileMenuOpen = !mobileMenuOpen"
          >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path
                v-if="!mobileMenuOpen"
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M4 6h16M4 12h16M4 18h16"
              />
              <path
                v-else
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M6 18L18 6M6 6l12 12"
              />
            </svg>
          </button>
        </div>
      </div>
    </div>

    <!-- Row 2: Top Workspace Navigation Bar (Sidebar Moved on Top) -->
    <div v-if="showSidebar" :class="navStripShellClass">
      <div :class="containerClass">
        <nav class="hidden lg:flex items-center gap-1.5 overflow-x-auto py-2">
          <div :class="navListWrapperClass">
            <NuxtLink
              v-for="link in navLinks"
              :key="link.to"
              :to="link.to"
              class="px-3.5 py-1.5 text-xs whitespace-nowrap transition shrink-0"
              :class="navLinkClass(isActive(link.to))"
            >
              {{ link.label }}
            </NuxtLink>
          </div>
        </nav>

        <!-- Mobile Drawer Menu -->
        <nav
          v-if="mobileMenuOpen"
          class="lg:hidden py-3 border-t flex flex-wrap gap-2"
          :class="mobileBorderClass"
        >
          <NuxtLink
            v-for="link in navLinks"
            :key="link.to"
            :to="link.to"
            class="px-3 py-1.5 text-xs transition"
            :class="navLinkClass(isActive(link.to))"
            @click="mobileMenuOpen = false"
          >
            {{ link.label }}
          </NuxtLink>
          <NuxtLink
            to="/"
            class="px-3 py-1.5 text-xs transition"
            :class="navLinkClass(false)"
            @click="mobileMenuOpen = false"
          >
            Public Site
          </NuxtLink>
        </nav>
      </div>
    </div>
  </header>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import PortalLogo from '~/components/portal/PortalLogo.vue';
import {
  getEmployeeWorkspaceLinks,
  getEmployerWorkspaceLinks,
  isWorkspaceLinkActive,
} from '~/composables/useWorkspaceNavigation';

const props = defineProps<{
  persona: 'employee' | 'employer';
}>();

const route = useRoute();
const { companyName, logoSize: globalLogoSize } = useThemeConfig();
const { token: employeeToken, employee, fetchEmployee, logout: logoutEmployee } = useEmployeeAuth();
const { token: employerToken, employer, fetchEmployer, logout: logoutEmployer } = useEmployerAuth();

onMounted(() => {
  if (props.persona === 'employer' && employerToken.value && !employer.value) {
    fetchEmployer().catch(() => {});
  } else if (props.persona === 'employee' && employeeToken.value && !employee.value) {
    fetchEmployee().catch(() => {});
  }
});

const sectionSlug = computed(() =>
  props.persona === 'employer' ? 'employer-dashboard' : 'employee-dashboard',
);

const { themeSlug, profile, buttonClass, containerClass, containerStyle, isSectionShown } =
  useResolvedSectionTheme(sectionSlug.value);

const showSidebar = computed(() => isSectionShown('show_sidebar', true));
const accountMenuOpen = ref(false);
const mobileMenuOpen = ref(false);
const loggingOut = ref(false);
const jobSearchQuery = ref('');

const submitJobSearch = async () => {
  const q = jobSearchQuery.value.trim();
  await navigateTo(q ? `/jobs?q=${encodeURIComponent(q)}` : '/jobs');
};

const searchInputClass = computed(() => {
  if (themeSlug.value === 'bold') {
    return 'bg-white border-2 border-slate-950 text-slate-950 rounded-none placeholder:text-slate-600';
  }
  if (isHeaderDark.value) {
    return 'bg-slate-900/90 border-slate-700 text-white rounded-full placeholder:text-slate-400 focus:border-primary-400';
  }
  if (themeSlug.value === 'corporate-theme') {
    return 'bg-slate-50 border-slate-300 text-slate-900 rounded-xs placeholder:text-slate-400 focus:border-primary-600';
  }
  return 'bg-white border-slate-200 text-slate-800 rounded-full placeholder:text-slate-400 focus:border-primary-500 shadow-2xs';
});

const searchSubmitClass = computed(() => {
  if (themeSlug.value === 'bold') {
    return 'bg-slate-950 text-amber-300 rounded-none hover:bg-primary-600 hover:text-white';
  }
  if (themeSlug.value === 'corporate-theme') {
    return 'bg-primary-700 text-white rounded-xs hover:bg-primary-800';
  }
  return 'bg-primary-600 text-white rounded-full hover:bg-primary-700';
});

const dashboardHomePath = computed(() =>
  props.persona === 'employer' ? '/employer/dashboard' : '/employee/dashboard',
);

const personaLabel = computed(() =>
  props.persona === 'employer' ? 'Employer Portal' : 'Candidate Portal',
);

const personaSubtitle = computed(() => {
  if (props.persona === 'employer') {
    return employer.value?.company_name || 'Recruitment & ATS Workspace';
  }
  return employee.value?.email || 'Personal Career Workspace';
});

const primaryAction = computed(() =>
  props.persona === 'employer'
    ? { label: '+ Post Job', to: '/employer/jobs/create' }
    : { label: 'Browse Jobs', to: '/jobs' },
);

const displayName = computed(() => {
  if (props.persona === 'employer') {
    return employer.value?.fullname || employer.value?.company_name || 'Employer';
  }
  return employee.value?.fullname || 'Candidate';
});

const displayEmail = computed(() => {
  if (props.persona === 'employer') {
    return employer.value?.email || 'Employer Account';
  }
  return employee.value?.email || 'Candidate Account';
});

const userInitials = computed(
  () =>
    displayName.value
      .split(/\s+/)
      .filter(Boolean)
      .slice(0, 2)
      .map((p: string) => p[0])
      .join('')
      .toUpperCase() || 'U',
);

const navLinks = computed(() =>
  props.persona === 'employer'
    ? getEmployerWorkspaceLinks(employer.value)
    : getEmployeeWorkspaceLinks(employee.value),
);

const accountMenuLinks = computed(() =>
  props.persona === 'employer'
    ? [
        { label: 'Overview', to: '/employer/dashboard' },
        { label: 'Company Profile', to: '/employer/profile' },
        { label: 'Applicants (ATS)', to: '/employer/candidates' },
        { label: 'Public Website', to: '/' },
      ]
    : [
        { label: 'Overview', to: '/employee/dashboard' },
        { label: 'My Profile', to: '/employee/profile' },
        { label: 'Privacy Settings', to: '/employee/profile?tab=privacy' },
        { label: 'Resume Sharing', to: '/employee/resume-sharing' },
        { label: 'Public Website', to: '/' },
      ],
);

const isActive = (to: string) => isWorkspaceLinkActive(route.path, to);

const isHeaderDark = computed(() => {
  if (profile.value.isDark) return true;
  if (themeSlug.value === 'professional') return true;
  if (themeSlug.value === 'classic') return false;
  return false;
});

const headerShellClass = computed(() => {
  switch (themeSlug.value) {
    case 'dark-theme':
      return 'bg-slate-950/95 backdrop-blur-md border-b border-slate-800 text-slate-100';
    case 'light-theme':
      return 'bg-white/90 backdrop-blur-xl border-b border-sky-100 text-slate-800 shadow-2xs';
    case 'corporate-theme':
      return 'bg-white border-b border-slate-300 border-t-4 border-t-primary-700 text-slate-950';
    case 'creative':
      return 'bg-gradient-to-r from-white via-primary-50/50 to-secondary-50/60 border-b border-primary-100 text-slate-900';
    case 'bold':
      return 'bg-amber-300 border-b-4 border-slate-950 text-slate-950';
    case 'classic':
      return 'bg-stone-50 border-b-2 border-stone-300 text-stone-900 font-serif';
    case 'modern':
      return 'bg-white border-b border-zinc-200 text-zinc-950';
    case 'professional':
      return 'bg-slate-900 border-b-4 border-b-primary-600 text-white';
    default:
      return 'bg-white border-b border-slate-200 text-slate-900 shadow-2xs';
  }
});

const navStripShellClass = computed(() => {
  switch (themeSlug.value) {
    case 'dark-theme':
      return 'bg-slate-900/90 border-t border-slate-800';
    case 'light-theme':
      return 'bg-sky-50/50 border-t border-sky-100/70';
    case 'corporate-theme':
      return 'bg-slate-50 border-t border-slate-200';
    case 'creative':
      return 'bg-white/75 border-t border-primary-100/70';
    case 'bold':
      return 'bg-white border-t-4 border-slate-950';
    case 'classic':
      return 'bg-white border-t border-stone-200';
    case 'modern':
      return 'bg-zinc-50 border-t border-zinc-200/80';
    case 'professional':
      return 'bg-slate-800/95 border-t border-slate-700';
    default:
      return 'bg-slate-50/85 border-t border-slate-200/80';
  }
});

const navListWrapperClass = computed(() => {
  if (themeSlug.value === 'light-theme') {
    return 'inline-flex items-center gap-1 rounded-full p-1 bg-white/90 border border-sky-100 shadow-2xs';
  }
  return 'flex items-center gap-1.5';
});

const navLinkClass = (active: boolean) => {
  if (themeSlug.value === 'bold') {
    return active
      ? 'bg-slate-950 text-amber-300 border-2 border-slate-950 font-black uppercase'
      : 'bg-white text-slate-950 border-2 border-slate-950 hover:bg-amber-200 font-black uppercase';
  }
  if (themeSlug.value === 'professional') {
    return active
      ? 'bg-primary-600 text-white rounded-md font-semibold shadow-2xs'
      : 'text-slate-200 hover:bg-slate-700 hover:text-white rounded-md font-medium';
  }
  if (themeSlug.value === 'dark-theme') {
    return active
      ? 'bg-primary-600/20 text-primary-300 border border-primary-500/40 rounded-lg font-semibold'
      : 'text-slate-300 hover:bg-slate-800 hover:text-white rounded-lg font-medium';
  }
  if (themeSlug.value === 'classic') {
    return active
      ? 'border-b-2 border-primary-700 text-primary-800 font-bold'
      : 'text-stone-600 hover:text-stone-950 font-medium';
  }
  return active ? profile.value.navActiveClass : profile.value.navInactiveClass;
};

const logoBadgeClass = computed(() =>
  themeSlug.value === 'bold'
    ? 'bg-slate-950 text-amber-300 border-2 border-slate-950 flex items-center justify-center shrink-0'
    : 'bg-primary-600 flex items-center justify-center shrink-0',
);

const titleTextClass = computed(() =>
  isHeaderDark.value
    ? 'text-white'
    : themeSlug.value === 'bold'
      ? 'text-slate-950 font-black'
      : 'text-slate-900',
);

const mutedTextClass = computed(() =>
  isHeaderDark.value
    ? 'text-slate-300'
    : themeSlug.value === 'bold'
      ? 'text-slate-800 font-semibold'
      : 'text-slate-500',
);

const personaBadgeClass = computed(() => {
  if (themeSlug.value === 'bold') {
    return 'bg-slate-950 text-amber-300 border-2 border-slate-950';
  }
  if (isHeaderDark.value) {
    return 'bg-primary-500/20 text-primary-300 border border-primary-400/30 rounded-full';
  }
  return 'bg-primary-50 text-primary-700 border border-primary-200 rounded-full';
});

const publicLinkClass = computed(() => {
  if (themeSlug.value === 'bold') {
    return 'bg-white text-slate-950 border-2 border-slate-950 font-black uppercase';
  }
  if (isHeaderDark.value) {
    return 'text-slate-200 hover:bg-white/10 rounded-lg';
  }
  return 'text-slate-600 hover:bg-slate-100 rounded-lg';
});

const accountBtnClass = computed(() => {
  if (themeSlug.value === 'bold') {
    return 'bg-white border-2 border-slate-950 text-slate-950 rounded-none';
  }
  if (isHeaderDark.value) {
    return 'bg-slate-800/90 border-slate-700 text-white rounded-xl hover:bg-slate-800';
  }
  if (themeSlug.value === 'light-theme') {
    return 'bg-white border-sky-200 text-slate-800 rounded-full hover:border-primary-300';
  }
  return 'bg-white border-slate-200 text-slate-800 rounded-lg hover:bg-slate-50';
});

const avatarBadgeClass = computed(() =>
  themeSlug.value === 'bold' ? 'bg-slate-950 text-amber-300' : 'bg-primary-600 text-white',
);

const dropdownItemClass = computed(() =>
  profile.value.isDark
    ? 'text-slate-200 hover:bg-slate-800 hover:text-white'
    : 'text-slate-700 hover:bg-slate-50 hover:text-primary-600',
);

const mobileToggleClass = computed(() =>
  isHeaderDark.value ? 'text-white hover:bg-white/10' : 'text-slate-700 hover:bg-slate-100',
);

const mobileBorderClass = computed(() =>
  isHeaderDark.value ? 'border-slate-700' : 'border-slate-200',
);

const handleLogout = async () => {
  loggingOut.value = true;
  accountMenuOpen.value = false;
  try {
    if (props.persona === 'employer') {
      await logoutEmployer();
      await navigateTo('/employer/login');
    } else {
      await logoutEmployee();
      await navigateTo('/employee/login');
    }
  } finally {
    loggingOut.value = false;
  }
};
</script>
