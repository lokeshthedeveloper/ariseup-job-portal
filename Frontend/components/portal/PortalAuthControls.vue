<template>
  <div class="flex items-center gap-3">
    <!-- Logged-In User Controls -->
    <template v-if="activeSession.isLoggedIn">
      <div class="relative group">
        <button
          type="button"
          class="flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold border transition"
          :class="
            isDark
              ? 'border-slate-700 bg-slate-800 text-slate-100 hover:bg-slate-700'
              : isBold
                ? 'border-4 border-primary-500 bg-white text-slate-900 rounded-none uppercase font-black'
                : 'border-slate-200 bg-slate-50 text-slate-800 hover:bg-slate-100'
          "
        >
          <span>{{ activeSession.name }}</span>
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
          class="absolute right-0 mt-1 w-52 rounded-lg shadow-lg hidden group-hover:block py-1 z-50 border"
          :class="
            isDark
              ? 'bg-slate-800 border-slate-700 text-slate-200'
              : 'bg-white border-slate-100 text-slate-700'
          "
        >
          <div
            class="px-4 py-2 border-b text-xs"
            :class="isDark ? 'border-slate-700 text-slate-400' : 'border-slate-100 text-slate-500'"
          >
            Signed in as <strong class="capitalize">{{ activeSession.persona }}</strong>
          </div>
          <NuxtLink
            :to="activeSession.dashboardPath"
            class="block px-4 py-2 text-sm hover:bg-primary-50 hover:text-primary-600 transition"
          >
            Dashboard
          </NuxtLink>
          <NuxtLink
            :to="activeSession.profilePath"
            class="block px-4 py-2 text-sm hover:bg-primary-50 hover:text-primary-600 transition"
          >
            My Profile
          </NuxtLink>
          <button
            type="button"
            @click="handleLogout"
            class="w-full text-left block px-4 py-2 text-sm text-red-600 hover:bg-red-50 transition"
          >
            Log Out
          </button>
        </div>
      </div>
    </template>

    <!-- Guest Controls -->
    <template v-else>
      <div v-if="showEmployerMenu" class="relative group hidden lg:block">
        <button
          type="button"
          class="flex items-center gap-1 text-sm font-medium transition px-3 py-2"
          :class="
            isDark
              ? 'text-slate-300 hover:text-white'
              : isBold
                ? 'text-slate-800 font-black uppercase hover:text-primary-600'
                : 'text-slate-700 hover:text-primary-600'
          "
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
          class="absolute right-0 mt-1 w-48 rounded-lg shadow-lg hidden group-hover:block py-1 z-50 border"
          :class="
            isDark
              ? 'bg-slate-800 border-slate-700 text-slate-200'
              : 'bg-white border-slate-100 text-slate-700'
          "
        >
          <NuxtLink
            to="/employer/login"
            class="block px-4 py-2 text-sm hover:bg-primary-50 hover:text-primary-600 transition"
          >
            Employer Login
          </NuxtLink>
          <NuxtLink
            to="/employer/register"
            class="block px-4 py-2 text-sm hover:bg-primary-50 hover:text-primary-600 transition"
          >
            Employer Register
          </NuxtLink>
          <NuxtLink
            to="/employer/jobs/create"
            class="block px-4 py-2 text-sm hover:bg-primary-50 hover:text-primary-600 transition"
          >
            Post a Job
          </NuxtLink>
        </div>
      </div>

      <NuxtLink
        v-if="showReferralMenu"
        to="/referral/login"
        class="hidden xl:inline-block text-sm font-medium px-2 py-2 transition"
        :class="
          isDark ? 'text-slate-300 hover:text-white' : 'text-slate-700 hover:text-primary-600'
        "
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
import { computed } from 'vue';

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
  buttonStyle: {
    type: Object,
    default: () => ({}),
  },
});

const { showEmployerMenu, showReferralMenu, activeSession, handleLogout } = usePortalNavigation();

const isDark = computed(() => props.variant === 'dark');
const isBold = computed(() => props.variant === 'bold');

const secondaryClass = computed(() => {
  if (isDark.value) return 'text-primary-400 hover:text-primary-300';
  if (isBold.value) return 'uppercase font-black text-slate-800 hover:text-primary-600';
  return 'text-primary-600 hover:text-primary-700';
});

const primaryClass = computed(() => {
  if (isBold.value) {
    return 'bg-secondary-500 text-white border-4 border-primary-500 font-black uppercase rounded-none shadow-[3px_3px_0px_0px_rgba(var(--color-primary-500),1)] hover:shadow-none';
  }
  return 'bg-primary-600 text-white rounded-lg hover:bg-primary-700 shadow-sm';
});
</script>
