<template>
  <NuxtLayout name="theme">
    <PortalWorkspaceShell narrow>
      <template #default="{ profile, cardClass, inputClass, primaryBtnClass }">
        <div class="max-w-md mx-auto p-6 md:p-8 space-y-6" :class="cardClass">
          <div class="text-center space-y-2">
            <p class="text-xs font-bold uppercase tracking-wider" :class="profile.badgeClass">
              {{ company?.name || 'Referral Portal' }}
            </p>
            <h1 class="text-2xl sm:text-3xl" :class="profile.headingClass">Partner Sign In</h1>
            <p class="text-sm" :class="profile.mutedTextClass">
              Access referral links, candidate progress, and commission payouts.
            </p>
          </div>

          <ThemeAlertBanner variant="error" :message="errorMsg" />

          <form class="space-y-4" @submit.prevent="handleLogin">
            <div>
              <label class="block text-sm font-semibold mb-1.5" :class="profile.bodyTextClass">
                Email
              </label>
              <input
                v-model="email"
                type="email"
                required
                class="w-full px-4 py-3 text-sm"
                :class="inputClass"
              />
            </div>
            <div>
              <label class="block text-sm font-semibold mb-1.5" :class="profile.bodyTextClass">
                Password
              </label>
              <input
                v-model="password"
                type="password"
                required
                class="w-full px-4 py-3 text-sm"
                :class="inputClass"
              />
            </div>
            <button
              type="submit"
              :disabled="loading"
              class="w-full py-3 text-sm cursor-pointer disabled:opacity-60"
              :class="primaryBtnClass"
            >
              {{ loading ? 'Signing In...' : 'Sign In' }}
            </button>
          </form>

          <p class="text-center text-sm" :class="profile.mutedTextClass">
            New partner?
            <NuxtLink to="/referral/register" :class="profile.linkClass">
              Join Referral Program
            </NuxtLink>
          </p>
        </div>
      </template>
    </PortalWorkspaceShell>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';
import PortalWorkspaceShell from '~/components/website/PortalWorkspaceShell.vue';
import ThemeAlertBanner from '~/components/ui/ThemeAlertBanner.vue';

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
