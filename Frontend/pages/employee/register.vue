<template>
  <NuxtLayout name="theme">
    <component
      :is="registrationLayout"
      :company="company"
      title="Create your employee account"
      subtitle="Register directly inside your company-branded job portal and continue into a personalized employee dashboard."
    >
      <div>
        <div class="mb-8 flex items-start justify-between gap-4">
          <div>
            <p class="text-sm font-medium text-slate-500">Employee registration</p>
            <h2 :class="titleClass">Start your profile</h2>
          </div>
          <NuxtLink to="/employee/login" :class="linkClass"> Already registered? </NuxtLink>
        </div>

        <div
          v-if="authError"
          class="mb-6 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700"
        >
          {{ authError }}
        </div>

        <div
          v-if="pendingApprovalMessage"
          class="mb-6 rounded-2xl border border-amber-300 bg-amber-50 p-5 text-sm text-amber-950 space-y-2"
        >
          <p class="font-semibold">Membership Pending Administrator Approval</p>
          <p>{{ pendingApprovalMessage }}</p>
          <NuxtLink
            to="/employee/login"
            class="inline-block font-semibold text-amber-900 underline"
          >
            Return to Employee Login
          </NuxtLink>
        </div>

        <form v-if="!pendingApprovalMessage" class="space-y-5" @submit.prevent="submitRegistration">
          <div>
            <label :class="labelClass">Full name</label>
            <input
              v-model="form.fullname"
              type="text"
              :class="inputClass"
              placeholder="Enter your full name"
              required
            />
          </div>

          <div class="grid gap-5 md:grid-cols-2">
            <div>
              <label :class="labelClass">Email address</label>
              <input
                v-model="form.email"
                type="email"
                :class="inputClass"
                placeholder="you@company.com"
                required
              />
            </div>
            <div>
              <label :class="labelClass">Mobile number</label>
              <input
                v-model="form.mobile_number"
                type="tel"
                :class="inputClass"
                placeholder="+91 9876543210"
                required
              />
            </div>
          </div>

          <div class="grid gap-5 md:grid-cols-2">
            <div>
              <label :class="labelClass">Password</label>
              <input
                v-model="form.password"
                type="password"
                :class="inputClass"
                placeholder="Minimum 8 characters"
                required
              />
            </div>
            <div>
              <label :class="labelClass">Confirm password</label>
              <input
                v-model="form.password_confirmation"
                type="password"
                :class="inputClass"
                placeholder="Repeat password"
                required
              />
            </div>
          </div>

          <div v-if="company?.allow_multiple_profiles_per_contact">
            <label :class="labelClass">Profile Label (optional)</label>
            <input
              v-model="form.profile_label"
              type="text"
              :class="inputClass"
              placeholder="e.g. Frontend Developer / Sales Lead"
            />
          </div>

          <div
            v-if="requiresOtpVerification"
            class="rounded-2xl border border-amber-200 bg-amber-50 p-4 space-y-3"
          >
            <p class="text-sm font-medium text-amber-900">
              An existing verified profile matches your contact details. Verify ownership using your
              existing password above or via OTP to link your profile to {{ company?.name }}.
            </p>
            <div class="flex flex-wrap gap-3 text-xs font-semibold text-amber-900">
              <label class="inline-flex items-center gap-1.5 cursor-pointer">
                <input v-model="form.otp_type" type="radio" value="email" /> Email OTP
              </label>
              <label class="inline-flex items-center gap-1.5 cursor-pointer">
                <input v-model="form.otp_type" type="radio" value="phone" /> Mobile OTP
              </label>
            </div>
            <div class="flex flex-col sm:flex-row gap-3">
              <input
                v-model="form.otp"
                type="text"
                maxlength="6"
                :class="inputClass"
                placeholder="Enter 4-6 digit OTP"
              />
              <button
                type="button"
                class="px-4 py-2.5 rounded-xl border border-amber-300 bg-white text-sm font-semibold text-amber-900 hover:bg-amber-100 whitespace-nowrap"
                @click="requestVerificationOtp"
              >
                {{ otpSent ? 'Resend OTP' : 'Send OTP' }}
              </button>
            </div>
          </div>

          <label class="flex items-start gap-3 text-sm text-slate-600 cursor-pointer">
            <input
              v-model="form.terms_accepted"
              type="checkbox"
              class="mt-1 h-4 w-4 rounded border-slate-300 text-primary-600"
              required
            />
            <span
              >I agree to the Terms &amp; Conditions and Privacy Policy for
              {{ company?.name || 'this portal' }}.</span
            >
          </label>

          <button type="submit" :class="buttonClass" :disabled="loading">
            {{
              loading
                ? 'Creating account...'
                : requiresOtpVerification
                  ? 'Verify & Activate Profile'
                  : 'Create employee account'
            }}
          </button>
        </form>
      </div>
    </component>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, reactive, ref } from 'vue';

definePageMeta({
  layout: false,
});

const { company, themeSlug, getComponentPath, getThemeComponent } = useThemeConfig();
const { register, sendOtp, loading, authError, token } = useEmployeeAuth();
const requiresOtpVerification = ref(false);
const otpSent = ref(false);
const pendingApprovalMessage = ref<string | null>(null);

if (token.value) {
  await navigateTo('/employee/dashboard');
}

const registrationLayout = computed(() => {
  const path =
    getComponentPath('employee-registration') || 'default-theme.components.employee-registration';
  return (
    getThemeComponent(path) || getThemeComponent('default-theme.components.employee-registration')
  );
});

const inputClass = computed(() => {
  if (themeSlug.value === 'bold') {
    return 'w-full rounded-none border-4 border-primary-500 bg-white px-4 py-3 text-primary-950 font-bold uppercase shadow-[4px_4px_0px_0px_rgba(var(--color-secondary-500),1)] outline-none focus:translate-x-[2px] focus:translate-y-[2px] focus:shadow-none transition';
  } else if (themeSlug.value === 'classic') {
    return 'w-full rounded-none border-b-2 border-slate-300 bg-transparent px-2 py-3 text-slate-950 font-serif outline-none focus:border-primary-600 transition placeholder-slate-450';
  } else if (themeSlug.value === 'modern') {
    return 'w-full rounded-md border border-slate-200 bg-slate-50 px-4 py-3 text-slate-900 outline-none focus:bg-white focus:border-slate-800 transition';
  }
  return 'w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-primary-400 focus:ring-4 focus:ring-primary-100';
});

const labelClass = computed(() => {
  if (themeSlug.value === 'bold') {
    return 'mb-2 block text-xs font-black uppercase tracking-wider text-primary-700';
  } else if (themeSlug.value === 'classic') {
    return 'mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-500 font-serif';
  }
  return 'mb-2 block text-sm font-medium text-slate-700';
});

const buttonClass = computed(() => {
  if (themeSlug.value === 'bold') {
    return 'inline-flex w-full items-center justify-center rounded-none border-4 border-primary-600 bg-secondary-500 px-5 py-3.5 text-sm font-black uppercase text-white shadow-[4px_4px_0px_0px_rgba(var(--color-primary-600),1)] hover:translate-x-[2px] hover:translate-y-[2px] hover:shadow-none transition disabled:opacity-50 disabled:cursor-not-allowed';
  } else if (themeSlug.value === 'classic') {
    return 'inline-flex w-full items-center justify-center rounded-none bg-primary-600 px-5 py-3.5 text-sm font-bold text-white hover:bg-primary-700 font-serif tracking-widest uppercase transition disabled:opacity-50';
  } else if (themeSlug.value === 'modern') {
    return 'inline-flex w-full items-center justify-center rounded-md bg-black px-5 py-3.5 text-sm font-medium text-white hover:bg-slate-900 transition disabled:opacity-50';
  }
  return 'inline-flex w-full items-center justify-center rounded-2xl bg-primary-600 px-5 py-3.5 text-sm font-semibold text-white transition hover:bg-primary-700 shadow-md hover:shadow-primary-500/25 disabled:opacity-50';
});

const linkClass = computed(() => {
  if (themeSlug.value === 'bold') {
    return 'rounded-none border-4 border-primary-500 bg-white px-4 py-2 text-sm font-black uppercase text-secondary-600 shadow-[4px_4px_0px_0px_rgba(var(--color-secondary-300),1)] hover:translate-x-[2px] hover:translate-y-[2px] hover:shadow-none transition';
  } else if (themeSlug.value === 'classic') {
    return 'text-sm font-semibold text-primary-600 hover:text-primary-700 font-serif underline underline-offset-4';
  } else if (themeSlug.value === 'modern') {
    return 'text-sm font-medium text-slate-600 hover:text-black hover:underline underline-offset-4 transition';
  }
  return 'rounded-full border border-slate-200 px-4 py-2 text-sm font-medium text-slate-600 transition hover:border-slate-300 hover:text-slate-900';
});

const titleClass = computed(() => {
  if (themeSlug.value === 'bold') {
    return 'mt-2 text-2xl font-black uppercase tracking-wider text-primary-700';
  } else if (themeSlug.value === 'classic') {
    return 'mt-2 text-2xl font-bold font-serif text-slate-900';
  }
  return 'mt-2 text-2xl font-semibold text-slate-900';
});

const form = reactive({
  fullname: '',
  email: '',
  password: '',
  password_confirmation: '',
  mobile_number: '',
  profile_label: '',
  otp: '',
  otp_type: 'email' as 'email' | 'phone',
  terms_accepted: false,
});

const requestVerificationOtp = async () => {
  const identifier = form.otp_type === 'phone' ? form.mobile_number : form.email;
  if (!identifier) return;
  await sendOtp({ identifier, type: form.otp_type });
  otpSent.value = true;
};

const submitRegistration = async () => {
  pendingApprovalMessage.value = null;
  try {
    const response = await register({
      ...form,
      otp: requiresOtpVerification.value ? form.otp : undefined,
      otp_type: requiresOtpVerification.value ? form.otp_type : undefined,
    });
    if (response?.requires_approval || !response?.data?.token) {
      pendingApprovalMessage.value =
        response?.message || 'Your account registration is pending administrator approval.';
      return;
    }
    await navigateTo('/employee/dashboard');
  } catch (err: any) {
    if (err?.data?.error_code === 'ACCOUNT_EXISTS_VERIFY_OWNERSHIP') {
      requiresOtpVerification.value = true;
      await requestVerificationOtp().catch(() => {});
    }
  }
};

useHead({
  title: 'Employee Registration',
});
</script>
