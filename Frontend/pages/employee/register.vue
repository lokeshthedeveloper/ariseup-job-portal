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
            <p
              class="text-xs font-semibold uppercase tracking-wider"
              :class="profile.mutedTextClass"
            >
              Employee Registration
            </p>
            <h2 class="mt-1 text-2xl" :class="profile.headingClass">Start your profile</h2>
          </div>
          <NuxtLink
            to="/employee/login"
            class="px-4 py-2 text-xs shrink-0"
            :class="profile.outlineBtnClass"
          >
            Already registered?
          </NuxtLink>
        </div>

        <div v-if="authError" class="mb-6" :class="errorBannerClass">
          {{ authError }}
        </div>

        <div v-if="pendingApprovalMessage" class="mb-6 space-y-2" :class="noticeBannerClass">
          <p class="font-semibold">Membership Pending Administrator Approval</p>
          <p>{{ pendingApprovalMessage }}</p>
          <NuxtLink to="/employee/login" class="inline-block font-semibold underline">
            Return to Employee Login
          </NuxtLink>
        </div>

        <form v-if="!pendingApprovalMessage" class="space-y-5" @submit.prevent="submitRegistration">
          <div>
            <label class="mb-1.5 block text-sm font-medium" :class="profile.bodyTextClass">
              Full name
            </label>
            <input
              v-model="form.fullname"
              type="text"
              class="w-full px-4 py-3 text-sm outline-none"
              :class="inputClass"
              placeholder="Enter your full name"
              required
            />
          </div>

          <div class="grid gap-5 md:grid-cols-2">
            <div>
              <label class="mb-1.5 block text-sm font-medium" :class="profile.bodyTextClass">
                Email address
              </label>
              <input
                v-model="form.email"
                type="email"
                class="w-full px-4 py-3 text-sm outline-none"
                :class="inputClass"
                placeholder="you@company.com"
                required
              />
            </div>
            <div>
              <label class="mb-1.5 block text-sm font-medium" :class="profile.bodyTextClass">
                Mobile number
              </label>
              <input
                v-model="form.mobile_number"
                type="tel"
                class="w-full px-4 py-3 text-sm outline-none"
                :class="inputClass"
                placeholder="+91 9876543210"
                required
              />
            </div>
          </div>

          <div class="grid gap-5 md:grid-cols-2">
            <div>
              <label class="mb-1.5 block text-sm font-medium" :class="profile.bodyTextClass">
                Password
              </label>
              <input
                v-model="form.password"
                type="password"
                class="w-full px-4 py-3 text-sm outline-none"
                :class="inputClass"
                placeholder="Minimum 8 characters"
                required
              />
            </div>
            <div>
              <label class="mb-1.5 block text-sm font-medium" :class="profile.bodyTextClass">
                Confirm password
              </label>
              <input
                v-model="form.password_confirmation"
                type="password"
                class="w-full px-4 py-3 text-sm outline-none"
                :class="inputClass"
                placeholder="Repeat password"
                required
              />
            </div>
          </div>

          <div
            v-if="
              company?.allow_multiple_profiles_per_contact &&
              registrationFormConfig?.show_profile_label !== false
            "
          >
            <label class="mb-1.5 block text-sm font-medium" :class="profile.bodyTextClass">
              Profile Label (optional)
            </label>
            <input
              v-model="form.profile_label"
              type="text"
              class="w-full px-4 py-3 text-sm outline-none"
              :class="inputClass"
              placeholder="e.g. Frontend Developer / Sales Lead"
            />
          </div>

          <div v-if="requiresOtpVerification" class="space-y-3" :class="noticeBannerClass">
            <p class="text-sm font-medium">
              An existing verified profile matches your contact details. Verify ownership using your
              existing password above or via OTP to link your profile to {{ company?.name }}.
            </p>
            <div class="flex flex-wrap gap-3 text-xs font-semibold">
              <label class="inline-flex items-center gap-1.5 cursor-pointer">
                <input v-model="form.otp_type" type="radio" value="email" /> Email OTP
              </label>
              <label class="inline-flex items-center gap-1.5 cursor-pointer">
                <input v-model="form.otp_type" type="radio" value="phone" /> Mobile OTP
              </label>
            </div>
            <div class="flex flex-col sm:flex-row sm:items-end gap-3">
              <div class="flex-1">
                <ThemeOtpInput
                  v-model="form.otp"
                  :length="6"
                  label="Verification Code"
                  hint="Enter the 6-digit code sent to your selected channel."
                />
              </div>
              <button
                type="button"
                class="px-4 py-2.5 text-sm whitespace-nowrap cursor-pointer"
                :class="profile.outlineBtnClass"
                @click="requestVerificationOtp"
              >
                {{ otpSent ? 'Resend OTP' : 'Send OTP' }}
              </button>
            </div>
          </div>

          <p
            v-if="registrationFormConfig?.consent_note"
            class="text-xs leading-relaxed p-3 rounded-xl border"
            :class="[profile.dividerClass, profile.mutedTextClass]"
          >
            {{ registrationFormConfig.consent_note }}
          </p>

          <label
            class="flex items-start gap-3 text-sm cursor-pointer"
            :class="profile.bodyTextClass"
          >
            <input
              v-model="form.terms_accepted"
              type="checkbox"
              class="mt-1"
              :class="profile.checkboxClass"
              required
            />
            <span>
              I agree to the Terms &amp; Conditions and Privacy Policy for
              {{ company?.name || 'this portal' }}.
            </span>
          </label>

          <button
            type="submit"
            class="w-full px-5 py-3.5 text-sm cursor-pointer disabled:opacity-50"
            :class="buttonClass"
            :style="buttonStyle"
            :disabled="loading"
          >
            {{
              loading
                ? 'Creating account...'
                : requiresOtpVerification
                  ? 'Verify & Activate Profile'
                  : buttonText || 'Create employee account'
            }}
          </button>
        </form>
      </div>
    </component>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import ThemeOtpInput from '~/components/ui/ThemeOtpInput.vue';

definePageMeta({
  layout: false,
});

const { company, registrationFormConfig, resolveThemeComponent } = useThemeConfig();
const { register, sendOtp, loading, authError, token } = useEmployeeAuth();
const requiresOtpVerification = ref(false);
const otpSent = ref(false);
const pendingApprovalMessage = ref<string | null>(null);

const {
  buttonText,
  buttonStyle,
  profile,
  inputClass,
  buttonClass,
  errorBannerClass,
  noticeBannerClass,
} = useResolvedSectionTheme('employee-registration', {
  button_text: 'Create employee account',
});

if (token.value) {
  await navigateTo('/employee/dashboard');
}

const registrationLayout = computed(() => resolveThemeComponent('employee-registration'));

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
