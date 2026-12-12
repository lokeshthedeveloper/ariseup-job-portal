<template>
  <NuxtLayout name="theme">
    <PortalWorkspaceShell narrow>
      <div
        class="max-w-lg mx-auto bg-white rounded-2xl border border-slate-200 shadow-lg p-8 space-y-6"
      >
        <div class="text-center space-y-2">
          <p class="text-xs font-bold uppercase tracking-wider text-primary-600">
            {{ company?.name || 'Referral Partner Program' }}
          </p>
          <h1 class="text-3xl font-extrabold text-slate-900">Become a Referral Partner</h1>
          <p class="text-sm text-slate-600">
            Refer qualified talent to open jobs and earn commissions per successful hire.
          </p>
        </div>

        <div
          v-if="errorMsg"
          class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm font-medium"
        >
          {{ errorMsg }}
        </div>

        <form @submit.prevent="handleRegister" class="space-y-4">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-semibold text-slate-700 mb-1">Full Name *</label>
              <input
                v-model="form.fullname"
                type="text"
                required
                class="w-full px-4 py-2.5 border border-slate-300 rounded-xl"
              />
            </div>
            <div>
              <label class="block text-sm font-semibold text-slate-700 mb-1"
                >Agency / Firm Name (Optional)</label
              >
              <input
                v-model="form.company_name"
                type="text"
                class="w-full px-4 py-2.5 border border-slate-300 rounded-xl"
              />
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-semibold text-slate-700 mb-1">Email Address *</label>
              <input
                v-model="form.email"
                type="email"
                required
                class="w-full px-4 py-2.5 border border-slate-300 rounded-xl"
              />
            </div>
            <div>
              <label class="block text-sm font-semibold text-slate-700 mb-1">Mobile Number *</label>
              <input
                v-model="form.mobile_number"
                type="tel"
                required
                class="w-full px-4 py-2.5 border border-slate-300 rounded-xl"
              />
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-semibold text-slate-700 mb-1">Password *</label>
              <input
                v-model="form.password"
                type="password"
                required
                minlength="8"
                class="w-full px-4 py-2.5 border border-slate-300 rounded-xl"
              />
            </div>
            <div>
              <label class="block text-sm font-semibold text-slate-700 mb-1"
                >Confirm Password *</label
              >
              <input
                v-model="form.password_confirmation"
                type="password"
                required
                minlength="8"
                class="w-full px-4 py-2.5 border border-slate-300 rounded-xl"
              />
            </div>
          </div>

          <label class="flex items-start gap-2.5 text-sm text-slate-700 cursor-pointer">
            <input
              v-model="form.terms_accepted"
              type="checkbox"
              required
              class="mt-1 rounded border-slate-300 text-primary-600"
            />
            <span
              >I accept the Referral Partner Terms & Commission Guidelines on
              {{ company?.name || 'this portal' }}.</span
            >
          </label>

          <button
            type="submit"
            :disabled="loading"
            class="w-full py-3 bg-primary-600 hover:bg-primary-700 disabled:opacity-60 text-white font-semibold rounded-xl cursor-pointer"
          >
            {{ loading ? 'Creating Partner Account...' : 'Register as Referral Partner' }}
          </button>
        </form>

        <p class="text-center text-sm text-slate-600">
          Already a partner?
          <NuxtLink to="/referral/login" class="text-primary-600 hover:underline font-semibold"
            >Sign In</NuxtLink
          >
        </p>
      </div>
    </PortalWorkspaceShell>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import PortalWorkspaceShell from '~/components/website/PortalWorkspaceShell.vue';

const { company } = useThemeConfig();
const { register, loading } = useReferralAuth();

definePageMeta({ layout: false });

const form = reactive({
  fullname: '',
  company_name: '',
  email: '',
  mobile_number: '',
  password: '',
  password_confirmation: '',
  terms_accepted: false,
});

const errorMsg = ref<string | null>(null);

const handleRegister = async () => {
  errorMsg.value = null;
  try {
    await register({ ...form });
    await navigateTo('/referral/dashboard');
  } catch (err: any) {
    errorMsg.value = err?.data?.message || 'Registration failed. Please check your details.';
  }
};

useHead({
  title: computed(() => `Referral Partner Registration - ${company.value?.name || 'Job Portal'}`),
});
</script>
