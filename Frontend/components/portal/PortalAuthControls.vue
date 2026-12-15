<template>
  <div class="flex items-center gap-3">
    <!-- Logged-In User Controls -->
    <template v-if="activeSession.isLoggedIn">
      <div class="relative">
        <button
          type="button"
          class="flex items-center gap-2 px-4 py-2 text-sm font-semibold border transition cursor-pointer"
          :class="userButtonClass"
          @click="menuOpen = !menuOpen"
        >
          <span class="truncate max-w-[140px]">{{ activeSession.name }}</span>
          <svg class="w-4 h-4 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              d="M19 9l-7 7-7-7"
            />
          </svg>
        </button>
        <div
          v-show="menuOpen"
          class="absolute right-0 mt-1.5 w-56 shadow-lg py-1 z-50 border"
          :class="dropdownSurfaceClass"
          @mouseleave="menuOpen = false"
        >
          <div class="px-4 py-2 border-b text-xs" :class="dropdownDividerClass">
            Signed in as <strong class="capitalize">{{ activeSession.persona }}</strong>
          </div>
          <NuxtLink
            :to="activeSession.dashboardPath"
            class="block px-4 py-2 text-sm transition"
            :class="dropdownItemClass"
            @click="menuOpen = false"
          >
            Dashboard
          </NuxtLink>
          <NuxtLink
            :to="activeSession.profilePath"
            class="block px-4 py-2 text-sm transition"
            :class="dropdownItemClass"
            @click="menuOpen = false"
          >
            My Profile
          </NuxtLink>
          <button
            type="button"
            :disabled="loggingOut"
            class="w-full text-left block px-4 py-2 text-sm transition disabled:opacity-50 cursor-pointer"
            :class="
              isDark ? 'text-rose-400 hover:bg-rose-950/60' : 'text-rose-600 hover:bg-rose-50'
            "
            @click="onLogout"
          >
            {{ loggingOut ? 'Signing Out...' : 'Log Out' }}
          </button>
        </div>
      </div>
    </template>

    <!-- Guest Controls -->
    <template v-else>
      <div v-if="showEmployerMenu" class="relative group hidden lg:block">
        <button
          type="button"
          class="flex items-center gap-1 text-sm font-medium transition px-3 py-2 cursor-pointer"
          :class="employerToggleClass"
        >
          <span>Employers</span>
          <svg class="w-4 h-4 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              d="M19 9l-7 7-7-7"
            />
          </svg>
        </button>
        <div
          class="absolute right-0 mt-1 w-48 shadow-lg hidden group-hover:block py-1 z-50 border"
          :class="dropdownSurfaceClass"
        >
          <NuxtLink
            to="/employer/login"
            class="block px-4 py-2 text-sm transition"
            :class="dropdownItemClass"
          >
            Employer Login
          </NuxtLink>
          <NuxtLink
            to="/employer/register"
            class="block px-4 py-2 text-sm transition"
            :class="dropdownItemClass"
          >
            Employer Register
          </NuxtLink>
          <NuxtLink
            to="/employer/jobs/create"
            class="block px-4 py-2 text-sm transition"
            :class="dropdownItemClass"
          >
            Post a Job
          </NuxtLink>
        </div>
      </div>

      <NuxtLink
        v-if="showReferralMenu"
        to="/referral/login"
        class="hidden xl:inline-block text-sm font-medium px-2 py-2 transition"
        :class="isDark ? 'text-white/85 hover:text-white' : 'text-slate-700 hover:text-primary-600'"
      >
        Partners
      </NuxtLink>

      <NuxtLink
        to="/employee/login"
        class="text-sm font-semibold px-4 py-2 transition"
        :class="secondaryClass"
      >
        {{ secondaryButtonText || 'Login' }}
      </NuxtLink>
      <NuxtLink
        to="/employee/register"
        class="text-sm font-semibold px-5 py-2.5 transition"
        :class="primaryClass"
        :style="buttonStyle"
      >
        {{ buttonText || 'Sign Up' }}
      </NuxtLink>
    </template>
  </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';
import { getButtonVariantClass } from '~/utils/themeTokens';

const props = defineProps({
  variant: {
    type: String,
    default: 'light',
  },
  buttonText: {
    type: String,
    default: 'Sign Up',
  },
  secondaryButtonText: {
    type: String,
    default: 'Login',
  },
  buttonVariant: {
    type: String,
    default: undefined,
  },
  buttonStyle: {
    type: Object,
    default: () => ({}),
  },
  darkSurface: {
    type: Boolean,
    default: false,
  },
});

const { themeSlug } = useThemeConfig();
const { showEmployerMenu, showReferralMenu, activeSession, handleLogout } = usePortalNavigation();

const menuOpen = ref(false);
const loggingOut = ref(false);

const onLogout = async () => {
  loggingOut.value = true;
  menuOpen.value = false;
  try {
    await handleLogout();
  } finally {
    loggingOut.value = false;
  }
};

const isDark = computed(() => props.darkSurface || props.variant === 'dark');
const isBold = computed(() => props.variant === 'bold');
const isClassic = computed(() => props.variant === 'classic');

const userButtonClass = computed(() => {
  if (isBold.value) {
    return isDark.value
      ? 'border-4 border-white/40 bg-white/10 text-white rounded-none uppercase font-black hover:bg-white/20'
      : 'border-4 border-primary-600 bg-white text-slate-950 rounded-none uppercase font-black';
  }
  if (isClassic.value) {
    return isDark.value
      ? 'rounded-md border-white/25 bg-white/10 text-stone-100 font-serif hover:bg-white/20'
      : 'rounded-md border-stone-300 bg-stone-50 text-stone-800 font-serif hover:bg-stone-100';
  }
  if (isDark.value) {
    return 'rounded-lg border-slate-700 bg-slate-800 text-slate-100 hover:bg-slate-700';
  }
  return 'rounded-lg border-slate-200 bg-slate-50 text-slate-800 hover:bg-slate-100';
});

const dropdownSurfaceClass = computed(() => {
  if (isBold.value) {
    return isDark.value
      ? 'rounded-none border-4 border-white/30 bg-slate-950 text-white'
      : 'rounded-none border-4 border-slate-950 bg-white text-slate-950';
  }
  if (isDark.value) return 'rounded-xl bg-slate-900 border-slate-700 text-slate-200';
  return 'rounded-xl bg-white border-slate-100 text-slate-700';
});

const dropdownDividerClass = computed(() =>
  isDark.value ? 'border-slate-700 text-slate-400' : 'border-slate-100 text-slate-500',
);

const dropdownItemClass = computed(() => {
  if (isBold.value) {
    return isDark.value
      ? 'hover:bg-amber-300 hover:text-slate-950 font-black uppercase text-xs'
      : 'hover:bg-amber-300 hover:text-slate-950 font-black uppercase text-xs';
  }
  if (isClassic.value) {
    return isDark.value
      ? 'font-serif hover:bg-white/10 hover:text-white'
      : 'font-serif hover:bg-stone-100 hover:text-primary-800';
  }
  return isDark.value
    ? 'hover:bg-slate-800 hover:text-primary-300'
    : 'hover:bg-primary-50 hover:text-primary-600';
});

const employerToggleClass = computed(() => {
  if (isBold.value) {
    return isDark.value
      ? 'text-white font-black uppercase hover:text-amber-300'
      : 'text-slate-900 font-black uppercase hover:text-primary-600';
  }
  if (isClassic.value) {
    return isDark.value
      ? 'font-serif text-stone-100 hover:text-white'
      : 'font-serif text-stone-700 hover:text-primary-700';
  }
  if (isDark.value) return 'text-white/90 hover:text-white';
  return 'text-slate-700 hover:text-primary-600';
});

const secondaryClass = computed(() => {
  if (isBold.value) {
    return isDark.value
      ? 'uppercase font-black text-amber-300 hover:text-white'
      : 'uppercase font-black text-slate-900 hover:text-primary-600';
  }
  if (isClassic.value) {
    return isDark.value
      ? 'font-serif text-stone-100 hover:text-white'
      : 'font-serif text-primary-700 hover:text-primary-800';
  }
  if (isDark.value) return 'text-primary-300 hover:text-white';
  return 'text-primary-600 hover:text-primary-700';
});

const primaryClass = computed(() => {
  if (props.buttonVariant) {
    return getButtonVariantClass(props.buttonVariant, themeSlug.value);
  }
  if (isBold.value) {
    return 'bg-primary-600 text-white border-4 border-slate-950 font-black uppercase rounded-none shadow-[3px_3px_0px_0px_rgba(15,23,42,1)] hover:shadow-none';
  }
  if (isClassic.value) {
    return 'bg-primary-700 text-white rounded-md font-serif hover:bg-primary-800 shadow-xs';
  }
  return 'bg-primary-600 text-white rounded-lg hover:bg-primary-700 shadow-sm';
});
</script>
