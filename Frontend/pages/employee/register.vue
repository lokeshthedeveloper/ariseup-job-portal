<template>
  <NuxtLayout name="theme">
    <component
      :is="registrationLayout"
      :company="company"
      title="Create your candidate account"
      subtitle="Register once with your resume across your company-branded job portal."
    >
      <div>
        <div class="mb-6 flex items-start justify-between gap-4">
          <div>
            <p
              class="text-xs font-semibold uppercase tracking-wider"
              :class="profile.mutedTextClass"
            >
              Candidate Registration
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

        <SocialAuthButtons persona="employee" return-path="/employee/oauth-callback" />

        <div v-if="authError || localError" class="mb-6" :class="errorBannerClass">
          {{ localError || authError }}
        </div>

        <div v-if="pendingApprovalMessage" class="mb-6 space-y-2" :class="noticeBannerClass">
          <p class="font-semibold">Membership Pending Administrator Approval</p>
          <p>{{ pendingApprovalMessage }}</p>
          <NuxtLink to="/employee/login" class="inline-block font-semibold underline">
            Return to Candidate Login
          </NuxtLink>
        </div>

        <div
          v-else-if="!authSettings.enable_email_password_login"
          class="p-5 border text-sm"
          :class="[profile.subPanelClass, profile.dividerClass, profile.bodyTextClass]"
        >
          Email &amp; password registration is currently disabled for
          {{ company?.name || 'this portal' }}. Please continue using an enabled login option above.
        </div>

        <form v-else class="space-y-5" @submit.prevent="submitRegistration">
          <!-- 1 & 2. First Name & Last Name -->
          <div class="grid gap-4 md:grid-cols-2">
            <div>
              <label class="mb-1.5 block text-sm font-medium" :class="profile.bodyTextClass">
                First Name <span class="text-rose-500">*</span>
              </label>
              <input
                v-model="form.first_name"
                type="text"
                class="w-full px-4 py-3 text-sm outline-none"
                :class="inputClass"
                placeholder="First name"
                required
              />
            </div>
            <div>
              <label class="mb-1.5 block text-sm font-medium" :class="profile.bodyTextClass">
                Last Name <span class="text-rose-500">*</span>
              </label>
              <input
                v-model="form.last_name"
                type="text"
                class="w-full px-4 py-3 text-sm outline-none"
                :class="inputClass"
                placeholder="Last name"
                required
              />
            </div>
          </div>

          <!-- 3 & 4. Email Address & Mobile Number -->
          <div class="grid gap-4 md:grid-cols-2">
            <div>
              <label class="mb-1.5 block text-sm font-medium" :class="profile.bodyTextClass">
                Email Address <span class="text-rose-500">*</span>
              </label>
              <input
                v-model="form.email"
                type="email"
                class="w-full px-4 py-3 text-sm outline-none"
                :class="inputClass"
                placeholder="you@example.com"
                required
              />
            </div>
            <div>
              <label class="mb-1.5 block text-sm font-medium" :class="profile.bodyTextClass">
                Mobile Number <span class="text-rose-500">*</span>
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

          <!-- 5 & 6. Password & Confirm Password -->
          <div class="grid gap-4 md:grid-cols-2">
            <div>
              <label class="mb-1.5 block text-sm font-medium" :class="profile.bodyTextClass">
                Password <span class="text-rose-500">*</span>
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
                Confirm Password <span class="text-rose-500">*</span>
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

          <!-- 7. Upload Resume -->
          <ResumeUploadField
            v-model="form.resume"
            :required="true"
            :uploading="loading && Boolean(form.resume)"
            :upload-progress="uploadProgress"
            :parsing-status="parsingStatus"
            @validation-error="resumeValidationError = $event"
          />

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

          <!-- Privacy Policy Consent -->
          <div class="space-y-2.5">
            <label
              class="flex items-start gap-3 text-sm cursor-pointer"
              :class="profile.bodyTextClass"
            >
              <input
                v-model="form.privacy_policy_accepted"
                type="checkbox"
                class="mt-1"
                :class="profile.checkboxClass"
                required
              />
              <span>
                I accept the
                <NuxtLink
                  to="/privacy-policy"
                  target="_blank"
                  class="underline font-semibold text-primary-600 hover:text-primary-700"
                >
                  Privacy Policy &amp; Terms &amp; Conditions
                </NuxtLink>
                for {{ company?.name || 'this portal' }}.
                <span class="block text-xs mt-0.5" :class="profile.mutedTextClass">
                  Your profile is set to Private by default. You can review privacy details anytime
                  inside your Candidate Profile.
                </span>
              </span>
            </label>
          </div>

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
                  : buttonText || 'Create candidate account'
            }}
          </button>
        </form>
      </div>
    </component>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import ResumeUploadField from '~/components/portal/ResumeUploadField.vue';
import SocialAuthButtons from '~/components/portal/SocialAuthButtons.vue';
import ThemeOtpInput from '~/components/ui/ThemeOtpInput.vue';

definePageMeta({
  layout: false,
});

const { company, registrationFormConfig, authSettings, resolveThemeComponent } = useThemeConfig();
const { register, sendOtp, loading, authError, token } = useEmployeeAuth();
const requiresOtpVerification = ref(false);
const otpSent = ref(false);
const pendingApprovalMessage = ref<string | null>(null);
const localError = ref<string | null>(null);
const resumeValidationError = ref<string | null>(null);
const uploadProgress = ref(0);
const parsingStatus = ref<string | null>(null);

const {
  buttonText,
  buttonStyle,
  profile,
  inputClass,
  buttonClass,
  errorBannerClass,
  noticeBannerClass,
} = useResolvedSectionTheme('employee-registration', {
  button_text: 'Create candidate account',
});

if (token.value) {
  await navigateTo('/employee/dashboard');
}

const registrationLayout = computed(() => resolveThemeComponent('employee-registration'));

const form = reactive({
  first_name: '',
  last_name: '',
  email: '',
  mobile_number: '',
  password: '',
  password_confirmation: '',
  resume: null as File | null,
  privacy_policy_accepted: false,
  profile_label: '',
  otp: '',
  otp_type: 'email' as 'email' | 'phone',
});

const requestVerificationOtp = async () => {
  const identifier = form.otp_type === 'phone' ? form.mobile_number : form.email;
  if (!identifier) return;
  await sendOtp({ identifier, type: form.otp_type });
  otpSent.value = true;
};

const submitRegistration = async () => {
  if (loading.value) return;
  localError.value = null;
  pendingApprovalMessage.value = null;

  if (resumeValidationError.value) {
    localError.value = resumeValidationError.value;
    return;
  }

  if (!form.resume) {
    localError.value = 'Please upload your resume (PDF, DOC, or DOCX) to complete registration.';
    return;
  }

  if (form.password !== form.password_confirmation) {
    localError.value = 'Password and confirm password must match.';
    return;
  }

  try {
    uploadProgress.value = 0;
    const response = await register(
      {
        first_name: form.first_name,
        last_name: form.last_name,
        fullname: `${form.first_name} ${form.last_name}`.trim(),
        email: form.email,
        mobile_number: form.mobile_number,
        password: form.password,
        password_confirmation: form.password_confirmation,
        resume: form.resume,
        privacy_mode: 'private',
        sharing_consent: false,
        cross_company_sharing_consent: false,
        selected_discovery_company_ids: [],
        privacy_policy_accepted: form.privacy_policy_accepted,
        terms_accepted: form.privacy_policy_accepted,
        profile_label: form.profile_label || undefined,
        otp: requiresOtpVerification.value ? form.otp : undefined,
        otp_type: requiresOtpVerification.value ? form.otp_type : undefined,
      },
      (pct) => {
        uploadProgress.value = pct;
      },
    );

    parsingStatus.value = response?.data?.employee?.resume?.parsing_status || 'PENDING';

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
  title: 'Candidate Registration',
});
</script>
