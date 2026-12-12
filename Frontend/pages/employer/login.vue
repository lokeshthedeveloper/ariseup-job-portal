<template>
  <NuxtLayout name="theme">
    <section
      class="min-h-[calc(100vh-10rem)] flex items-center justify-center bg-slate-50 py-14 px-4"
    >
      <div
        class="w-full max-w-md bg-white rounded-2xl border border-slate-200 shadow-lg p-8 space-y-6"
      >
        <div class="text-center space-y-2">
          <p class="text-xs font-bold uppercase tracking-wider text-primary-600">
            {{ company?.name || 'Employer Portal' }}
          </p>
          <h1 class="text-3xl font-extrabold text-slate-900">Employer Sign In</h1>
          <p class="text-sm text-slate-600">
            Access your hiring dashboard, job postings, and recruiter team.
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
            <label class="block text-sm font-semibold text-slate-700 mb-1">Work Email</label>
            <input
              v-model="email"
              type="email"
              required
              placeholder="hr@yourcompany.com"
              class="w-full px-4 py-3 border border-slate-300 rounded-xl text-slate-900 focus:ring-2 focus:ring-primary-500 focus:outline-none"
            />
          </div>

          <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1">Password</label>
            <input
              v-model="password"
              type="password"
              required
              placeholder="Enter your password"
              class="w-full px-4 py-3 border border-slate-300 rounded-xl text-slate-900 focus:ring-2 focus:ring-primary-500 focus:outline-none"
            />
          </div>

          <button
            type="submit"
            :disabled="loading"
            class="w-full py-3 bg-primary-600 hover:bg-primary-700 disabled:opacity-60 text-white font-semibold rounded-xl transition cursor-pointer"
          >
            {{ loading ? 'Signing In...' : 'Sign In as Employer' }}
          </button>
        </form>

        <div class="space-y-3 pt-4 border-t border-slate-100">
          <p class="text-xs text-center text-slate-500 uppercase tracking-wider font-semibold">
            Or Continue With
          </p>
          <div class="grid grid-cols-3 gap-2">
            <a
              :href="socialUrl('google')"
              class="py-2 text-center border border-slate-300 rounded-xl text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
            >
              Google
            </a>
            <a
              :href="socialUrl('linkedin')"
              class="py-2 text-center border border-slate-300 rounded-xl text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
            >
              LinkedIn
            </a>
            <a
              :href="socialUrl('facebook')"
              class="py-2 text-center border border-slate-300 rounded-xl text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
            >
              Facebook
            </a>
          </div>
        </div>

        <p class="text-center text-sm text-slate-600">
          Need an employer account?
          <NuxtLink to="/employer/register" class="text-primary-600 hover:underline font-semibold">
            Register Company / Consultancy
          </NuxtLink>
        </p>
      </div>
    </section>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { getApiBaseUrl, getCurrentHostname } from '~/utils/api';

const { company } = useThemeConfig();
const { token, login, fetchEmployer, loading } = useEmployerAuth();
const route = useRoute();

definePageMeta({
  layout: false,
});

const email = ref('');
const password = ref('');
const errorMsg = ref<string | null>(null);

const socialUrl = (provider: string) => {
  const apiBase = getApiBaseUrl().replace(/\/$/, '');
  const hostname = getCurrentHostname();
  const redirectTo = import.meta.client
    ? `${window.location.origin}/employer/login`
    : '/employer/login';
  return `${apiBase}/auth/${provider}/redirect?persona=employer&hostname=${encodeURIComponent(hostname)}&redirect_to=${encodeURIComponent(redirectTo)}`;
};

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
  if (typeof route.query.oauth_token === 'string' && route.query.oauth_token) {
    token.value = route.query.oauth_token;
    const loaded = await fetchEmployer(true);
    if (loaded) {
      await navigateTo('/employer/dashboard');
    }
  }
});

useHead({
  title: computed(() => `Employer Login - ${company.value?.name || 'Job Portal'}`),
});
</script>
