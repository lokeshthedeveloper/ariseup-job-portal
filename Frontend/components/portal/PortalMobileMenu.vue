<template>
  <div :class="wrapperClass">
    <div
      v-if="mobileMenuStyle === 'drawer' || mobileMenuStyle === 'fullscreen'"
      class="flex items-center justify-between mb-4 pb-3 border-b"
      :class="dividerClass"
    >
      <span class="text-xs font-bold uppercase tracking-wider opacity-70">Navigation Menu</span>
      <button
        type="button"
        class="px-2.5 py-1 text-xs font-semibold border rounded-md cursor-pointer"
        :class="dividerClass"
        @click="$emit('close')"
      >
        Close
      </button>
    </div>

    <div class="flex flex-col space-y-2">
      <NuxtLink
        v-for="item in primaryNavLinks"
        :key="item.to"
        :to="item.to"
        class="py-1.5 font-medium hover:text-primary-600 transition"
        @click="$emit('close')"
      >
        {{ item.label }}
      </NuxtLink>
    </div>

    <div
      v-if="!activeSession.isLoggedIn && showEmployerMenu"
      class="flex flex-col space-y-2 pt-3 border-t"
      :class="dividerClass"
    >
      <span class="text-xs font-bold uppercase tracking-wider opacity-60">For Employers</span>
      <NuxtLink
        to="/employer/login"
        class="py-1 font-medium hover:text-primary-600"
        @click="$emit('close')"
      >
        Employer Login
      </NuxtLink>
      <NuxtLink
        to="/employer/register"
        class="py-1 font-medium hover:text-primary-600"
        @click="$emit('close')"
      >
        Employer Register
      </NuxtLink>
      <NuxtLink
        to="/employer/jobs/create"
        class="py-1 font-medium hover:text-primary-600"
        @click="$emit('close')"
      >
        Post a Job
      </NuxtLink>
    </div>

    <div
      v-if="!activeSession.isLoggedIn && showReferralMenu"
      class="flex flex-col space-y-2 pt-3 border-t"
      :class="dividerClass"
    >
      <span class="text-xs font-bold uppercase tracking-wider opacity-60">Referral Partners</span>
      <NuxtLink
        to="/referral/login"
        class="py-1 font-medium hover:text-primary-600"
        @click="$emit('close')"
      >
        Partner Login
      </NuxtLink>
      <NuxtLink
        to="/referral/register"
        class="py-1 font-medium hover:text-primary-600"
        @click="$emit('close')"
      >
        Partner Register
      </NuxtLink>
    </div>

    <div class="flex flex-col space-y-2 pt-3 border-t" :class="dividerClass">
      <template v-if="activeSession.isLoggedIn">
        <NuxtLink
          :to="activeSession.dashboardPath"
          class="px-4 py-2 text-center bg-primary-600 text-white font-medium"
          :class="
            isBold ? 'rounded-none border-2 border-slate-950 font-black uppercase' : 'rounded-lg'
          "
          @click="$emit('close')"
        >
          Dashboard ({{ activeSession.name }})
        </NuxtLink>
        <button
          type="button"
          class="px-4 py-2 text-center border border-red-300 text-red-600 font-medium cursor-pointer"
          :class="isBold ? 'rounded-none font-black uppercase' : 'rounded-lg'"
          @click="onLogout"
        >
          Log Out
        </button>
      </template>
      <template v-else>
        <NuxtLink
          to="/employee/login"
          class="px-4 py-2 text-center border border-primary-600 text-primary-600 font-medium"
          :class="isBold ? 'rounded-none border-4 font-black uppercase' : 'rounded-lg'"
          @click="$emit('close')"
        >
          {{ secondaryButtonText || 'Login' }}
        </NuxtLink>
        <NuxtLink
          to="/employee/register"
          class="px-4 py-2 text-center bg-primary-600 text-white font-medium"
          :class="
            isBold ? 'rounded-none border-4 border-slate-950 font-black uppercase' : 'rounded-lg'
          "
          @click="$emit('close')"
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
  mobileMenuStyle: {
    type: String,
    default: 'dropdown',
  },
});

const emit = defineEmits(['close']);
const { primaryNavLinks, showEmployerMenu, showReferralMenu, activeSession, handleLogout } =
  usePortalNavigation();

const { themeSlug } = useThemeConfig();
const isDark = computed(() => props.variant === 'dark' || themeSlug.value === 'dark-theme');
const isBold = computed(() => props.variant === 'bold' || themeSlug.value === 'bold');
const isClassic = computed(() => props.variant === 'classic' || themeSlug.value === 'classic');

const dividerClass = computed(() =>
  isDark.value
    ? 'border-slate-700'
    : isBold.value
      ? 'border-slate-950'
      : isClassic.value
        ? 'border-stone-300'
        : 'border-slate-200',
);

const wrapperClass = computed(() => {
  const palette = isDark.value
    ? 'bg-slate-900 border-slate-700 text-slate-200'
    : isBold.value
      ? 'bg-amber-50 border-slate-950 text-slate-950'
      : isClassic.value
        ? 'bg-stone-50 border-stone-300 text-stone-800 font-serif'
        : 'bg-white border-slate-200 text-slate-700';

  if (props.mobileMenuStyle === 'fullscreen') {
    return `fixed inset-0 z-50 p-6 overflow-y-auto space-y-5 ${palette}`;
  }
  if (props.mobileMenuStyle === 'drawer') {
    return `fixed inset-y-0 left-0 w-72 max-w-[85vw] z-50 p-6 overflow-y-auto shadow-2xl border-r space-y-5 ${palette}`;
  }
  return `mt-4 pb-4 border-t pt-4 space-y-4 ${dividerClass.value} ${isDark.value ? 'text-slate-200' : isBold.value ? 'text-slate-950' : 'text-slate-700'}`;
});

const onLogout = async () => {
  emit('close');
  await handleLogout();
};
</script>
