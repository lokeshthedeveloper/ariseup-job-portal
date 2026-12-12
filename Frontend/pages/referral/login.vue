<template>
  <NuxtLayout name="theme">
    <PortalWorkspaceShell narrow>
      <div
        class="max-w-md mx-auto bg-white rounded-2xl border border-slate-200 shadow-lg p-8 space-y-6"
      >
        <div class="text-center space-y-2">
          <p class="text-xs font-bold uppercase tracking-wider text-primary-600">
            {{ company?.name || 'Referral Portal' }}
          </p>
          <h1 class="text-3xl font-extrabold text-slate-900">Partner Sign In</h1>
          <p class="text-sm text-slate-600">
            Access referral links, candidate progress, and commission payouts.
          </p>
        </div>

        <div
          v-if="errorMsg"
          class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm font-medium"
        >
          {{ errorMsg }}
        </div>

        <form @submit.prevent="handleLogin" class="space-y-4">
          <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1">Email</label>
            <input
              v-model="email"
              type="email"
              required
              class="w-full px-4 py-3 border border-slate-300 rounded-xl"
            />
          </div>
          <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1">Password</label>
            <input
              v-model="password"
              type="password"
              required
              class="w-full px-4 py-3 border border-slate-300 rounded-xl"
            />
          </div>
          <button
            type="submit"
            :disabled="loading"
            class="w-full py-3 bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-xl cursor-pointer"
          >
            {{ loading ? 'Signing In...' : 'Sign In' }}
          </button>
        </form>

        <p class="text-center text-sm text-slate-600">
          New partner?
          <NuxtLink to="/referral/register" class="text-primary-600 hover:underline font-semibold"
            >Join Referral Program</NuxtLink
          >
        </p>
      </div>
    </PortalWorkspaceShell>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';
import PortalWorkspaceShell from '~/components/website/PortalWorkspaceShell.vue';

const { company } = useThemeConfig();
const { login, loading } = useReferralAuth();

definePageMeta({ layout: false });

const email = ref('');
const password = ref('');
const errorMsg = ref<string | null>(null);

const handleLogin = async () => {
  errorMsg.value = null;
  try {
    await login(email.value, password.value);
    await navigateTo('/referral/dashboard');
  } catch (err: any) {
    errorMsg.value = err?.data?.errors?.email?.[0] || err?.data?.message || 'Invalid credentials.';
  }
};

useHead({
  title: computed(() => `Referral Partner Login - ${company.value?.name || 'Job Portal'}`),
});
</script>
