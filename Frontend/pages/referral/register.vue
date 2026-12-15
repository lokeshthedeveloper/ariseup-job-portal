<template>
  <NuxtLayout name="theme">
    <PortalWorkspaceShell narrow>
      <template #default="{ profile, cardClass, inputClass, primaryBtnClass }">
        <div class="max-w-lg mx-auto p-6 md:p-8 space-y-6" :class="cardClass">
          <div class="text-center space-y-2">
            <p class="text-xs font-bold uppercase tracking-wider" :class="profile.badgeClass">
              {{ company?.name || 'Referral Partner Program' }}
            </p>
            <h1 class="text-2xl sm:text-3xl" :class="profile.headingClass">
              Become a Referral Partner
            </h1>
            <p class="text-sm" :class="profile.mutedTextClass">
              Refer qualified talent to open jobs and earn commissions per successful hire.
            </p>
          </div>

          <ThemeAlertBanner variant="error" :message="errorMsg" />

          <form class="space-y-4" @submit.prevent="handleRegister">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-semibold mb-1.5" :class="profile.bodyTextClass">
                  Full Name *
                </label>
                <input
                  v-model="form.fullname"
                  type="text"
                  required
                  class="w-full px-4 py-2.5 text-sm"
                  :class="inputClass"
                />
              </div>
              <div>
                <label class="block text-sm font-semibold mb-1.5" :class="profile.bodyTextClass">
                  Agency / Firm Name (Optional)
                </label>
                <input
                  v-model="form.company_name"
                  type="text"
                  class="w-full px-4 py-2.5 text-sm"
                  :class="inputClass"
                />
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-semibold mb-1.5" :class="profile.bodyTextClass">
                  Email Address *
                </label>
                <input
                  v-model="form.email"
                  type="email"
                  required
                  class="w-full px-4 py-2.5 text-sm"
                  :class="inputClass"
                />
              </div>
              <div>
                <label class="block text-sm font-semibold mb-1.5" :class="profile.bodyTextClass">
                  Mobile Number *
                </label>
                <input
                  v-model="form.mobile_number"
                  type="tel"
                  required
                  class="w-full px-4 py-2.5 text-sm"
                  :class="inputClass"
                />
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-semibold mb-1.5" :class="profile.bodyTextClass">
                  Password *
                </label>
                <input
                  v-model="form.password"
                  type="password"
                  required
                  minlength="8"
                  class="w-full px-4 py-2.5 text-sm"
                  :class="inputClass"
                />
              </div>
              <div>
                <label class="block text-sm font-semibold mb-1.5" :class="profile.bodyTextClass">
                  Confirm Password *
                </label>
                <input
                  v-model="form.password_confirmation"
                  type="password"
                  required
                  minlength="8"
                  class="w-full px-4 py-2.5 text-sm"
                  :class="inputClass"
                />
              </div>
            </div>

            <label
              class="flex items-start gap-2.5 text-sm cursor-pointer"
              :class="profile.bodyTextClass"
            >
              <input
                v-model="form.terms_accepted"
                type="checkbox"
                required
                class="mt-1"
                :class="profile.checkboxClass"
              />
              <span>
                I accept the Referral Partner Terms & Commission Guidelines on
                {{ company?.name || 'this portal' }}.
              </span>
            </label>

            <button
              type="submit"
              :disabled="loading"
              class="w-full py-3 text-sm cursor-pointer disabled:opacity-60"
              :class="primaryBtnClass"
            >
              {{ loading ? 'Creating Partner Account...' : 'Register as Referral Partner' }}
            </button>
          </form>

          <p class="text-center text-sm" :class="profile.mutedTextClass">
            Already a partner?
            <NuxtLink to="/referral/login" :class="profile.linkClass">Sign In</NuxtLink>
          </p>
        </div>
      </template>
    </PortalWorkspaceShell>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import PortalWorkspaceShell from '~/components/website/PortalWorkspaceShell.vue';
import ThemeAlertBanner from '~/components/ui/ThemeAlertBanner.vue';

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
