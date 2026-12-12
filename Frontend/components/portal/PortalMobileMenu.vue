<template>
  <div
    class="mt-4 pb-4 border-t pt-4 space-y-4"
    :class="isDark ? 'border-slate-700 text-slate-200' : 'border-slate-200 text-slate-700'"
  >
    <div class="flex flex-col space-y-2">
      <NuxtLink
        v-for="item in primaryNavLinks"
        :key="item.to"
        :to="item.to"
        @click="$emit('close')"
        class="py-1.5 font-medium hover:text-primary-600 transition"
      >
        {{ item.label }}
      </NuxtLink>
    </div>

    <div
      v-if="!activeSession.isLoggedIn && showEmployerMenu"
      class="flex flex-col space-y-2 pt-3 border-t"
      :class="isDark ? 'border-slate-700' : 'border-slate-100'"
    >
      <span class="text-xs font-bold uppercase tracking-wider text-slate-400">For Employers</span>
      <NuxtLink
        to="/employer/login"
        @click="$emit('close')"
        class="py-1 font-medium hover:text-primary-600"
        >Employer Login</NuxtLink
      >
      <NuxtLink
        to="/employer/register"
        @click="$emit('close')"
        class="py-1 font-medium hover:text-primary-600"
        >Employer Register</NuxtLink
      >
      <NuxtLink
        to="/employer/jobs/create"
        @click="$emit('close')"
        class="py-1 font-medium hover:text-primary-600"
        >Post a Job</NuxtLink
      >
    </div>

    <div
      v-if="!activeSession.isLoggedIn && showReferralMenu"
      class="flex flex-col space-y-2 pt-3 border-t"
      :class="isDark ? 'border-slate-700' : 'border-slate-100'"
    >
      <span class="text-xs font-bold uppercase tracking-wider text-slate-400"
        >Referral Partners</span
      >
      <NuxtLink
        to="/referral/login"
        @click="$emit('close')"
        class="py-1 font-medium hover:text-primary-600"
        >Partner Login</NuxtLink
      >
      <NuxtLink
        to="/referral/register"
        @click="$emit('close')"
        class="py-1 font-medium hover:text-primary-600"
        >Partner Register</NuxtLink
      >
    </div>

    <div
      class="flex flex-col space-y-2 pt-3 border-t"
      :class="isDark ? 'border-slate-700' : 'border-slate-200'"
    >
      <template v-if="activeSession.isLoggedIn">
        <NuxtLink
          :to="activeSession.dashboardPath"
          @click="$emit('close')"
          class="px-4 py-2 text-center bg-primary-600 text-white rounded-lg font-medium"
        >
          Dashboard ({{ activeSession.name }})
        </NuxtLink>
        <button
          type="button"
          @click="onLogout"
          class="px-4 py-2 text-center border border-red-300 text-red-600 rounded-lg font-medium"
        >
          Log Out
        </button>
      </template>
      <template v-else>
        <NuxtLink
          to="/employee/login"
          @click="$emit('close')"
          class="px-4 py-2 text-center border border-primary-600 text-primary-600 rounded-lg font-medium"
        >
          {{ secondaryButtonText || 'Login' }}
        </NuxtLink>
        <NuxtLink
          to="/employee/register"
          @click="$emit('close')"
          class="px-4 py-2 text-center bg-primary-600 text-white rounded-lg font-medium"
        >
          {{ buttonText || 'Sign Up' }}
        </NuxtLink>
      </template>
    </div>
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
});

const emit = defineEmits(['close']);
const { primaryNavLinks, showEmployerMenu, showReferralMenu, activeSession, handleLogout } =
  usePortalNavigation();

const isDark = computed(() => props.variant === 'dark');

const onLogout = async () => {
  emit('close');
  await handleLogout();
};
</script>
