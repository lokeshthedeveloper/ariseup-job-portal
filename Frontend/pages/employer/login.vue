<template>
  <NuxtLayout name="theme">
    <EmployerAuthShell
      component-slug="employer-login"
      title="Employer Sign In"
      subtitle="Access your hiring dashboard, job postings, and recruiter team."
      badge="Employer Portal"
    >
      <template #default="{ profile, inputClass, buttonClass, isDark }">
        <div class="space-y-6">
          <div
            v-if="errorMsg"
            class="p-4 rounded-xl border text-sm font-medium"
            :class="
              isDark
                ? 'bg-rose-950/60 border-rose-500/40 text-rose-200'
                : 'bg-rose-50 border-rose-200 text-rose-700'
            "
          >
            {{ errorMsg }}
          </div>

          <form class="space-y-4" @submit.prevent="handleLogin">
            <div>
              <label class="block text-sm font-semibold mb-1" :class="profile.bodyTextClass">
                Work Email
              </label>
              <input
                v-model="email"
                type="email"
                required
                placeholder="hr@yourcompany.com"
                class="w-full px-4 py-3 text-sm outline-none"
                :class="inputClass"
              />
            </div>

            <div>
              <label class="block text-sm font-semibold mb-1" :class="profile.bodyTextClass">
                Password
              </label>
              <input
                v-model="password"
                type="password"
                required
                placeholder="Enter your password"
                class="w-full px-4 py-3 text-sm outline-none"
                :class="inputClass"
              />
            </div>

            <button
              type="submit"
              :disabled="loading"
              class="w-full py-3 text-sm cursor-pointer disabled:opacity-60"
              :class="buttonClass"
            >
              {{ loading ? 'Signing In...' : 'Sign In as Employer' }}
            </button>
          </form>

          <div
            v-if="registrationFormConfig?.show_social_login !== false"
            class="space-y-3 pt-4 border-t"
            :class="profile.dividerClass"
          >
            <p
              class="text-xs text-center uppercase tracking-wider font-semibold"
              :class="profile.mutedTextClass"
            >
              Or Continue With
            </p>
            <div class="grid grid-cols-3 gap-2">
              <a
                :href="socialUrl('google')"
                class="py-2 text-center text-xs font-semibold transition"
                :class="profile.outlineBtnClass"
              >
                Google
              </a>
              <a
                :href="socialUrl('linkedin')"
                class="py-2 text-center text-xs font-semibold transition"
                :class="profile.outlineBtnClass"
              >
                LinkedIn
              </a>
              <a
                :href="socialUrl('facebook')"
                class="py-2 text-center text-xs font-semibold transition"
                :class="profile.outlineBtnClass"
              >
                Facebook
              </a>
            </div>
          </div>

          <p class="text-center text-sm" :class="profile.mutedTextClass">
            Need an employer account?
            <NuxtLink
              to="/employer/register"
              class="text-primary-600 hover:underline font-semibold"
            >
              Register Company / Consultancy
            </NuxtLink>
          </p>
        </div>
      </template>
    </EmployerAuthShell>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import EmployerAuthShell from '~/components/website/EmployerAuthShell.vue';
import { getSocialAuthUrl, portalFetch } from '~/utils/api';

const { company, registrationFormConfig } = useThemeConfig();
const { token, login, fetchEmployer, loading } = useEmployerAuth();
const route = useRoute();

definePageMeta({
  layout: false,
});

const email = ref('');
const password = ref('');
const errorMsg = ref<string | null>(null);

const socialUrl = (provider: string) => getSocialAuthUrl(provider, 'employer', '/employer/login');

const handleLogin = async () => {
  errorMsg.value = null;
  try {
    await login(email.value, password.value);
    await navigateTo('/employer/dashboard');
  } catch (err: any) {
    const errs = err?.data?.errors;
    errorMsg.value = errs?.email?.[0] || err?.data?.message || 'Unable to sign in.';
  }
};

onMounted(async () => {
  if (typeof route.query.oauth_error === 'string') {
    errorMsg.value = route.query.oauth_error;
  }
  const oauthCode = typeof route.query.oauth_code === 'string' ? route.query.oauth_code : '';
  if (oauthCode) {
    try {
      const res = await portalFetch<{
        success: boolean;
        message?: string;
        data?: { token: string };
      }>('/api/auth/social/exchange', {
        method: 'POST',
        body: { oauth_code: oauthCode },
      });
      if (res?.data?.token) {
        token.value = res.data.token;
        const loaded = await fetchEmployer(true);
        if (loaded) {
          await navigateTo('/employer/dashboard');
        }
      }
    } catch (err: any) {
      errorMsg.value = err?.data?.message || 'Social sign-in expired. Please try again.';
    }
  }
});

useHead({
  title: computed(() => `Employer Login - ${company.value?.name || 'Job Portal'}`),
});
</script>
