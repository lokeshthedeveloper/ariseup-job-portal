<template>
  <NuxtLayout name="theme">
    <component
      :is="loginLayout"
      :company="company"
      title="Welcome back to your candidate portal"
      subtitle="Sign in on your company domain using your enabled login method."
    >
      <div>
        <div class="mb-6 flex items-start justify-between gap-4">
          <div>
            <p
              class="text-xs font-semibold uppercase tracking-wider"
              :class="profile.mutedTextClass"
            >
              Candidate Login
            </p>
            <h2 class="mt-1 text-2xl" :class="profile.headingClass">Continue your session</h2>
          </div>
          <NuxtLink
            to="/employee/register"
            class="px-4 py-2 text-xs shrink-0"
            :class="profile.outlineBtnClass"
          >
            Create account
          </NuxtLink>
        </div>

        <SocialAuthButtons persona="employee" return-path="/employee/oauth-callback" />

        <div v-if="authError" class="mb-6" :class="errorBannerClass">
          {{ authError }}
        </div>

        <div v-if="approvalNotice" class="mb-6" :class="noticeBannerClass">
          {{ approvalNotice }}
        </div>

        <div
          v-if="!authSettings.enable_email_password_login"
          class="p-5 border text-sm"
          :class="[profile.subPanelClass, profile.dividerClass, profile.bodyTextClass]"
        >
          Email &amp; password sign-in is disabled for {{ company?.name || 'this portal' }}. Use
          Google or LinkedIn login above if enabled.
        </div>

        <form v-else class="space-y-5" @submit.prevent="submitLogin">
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
              Password
            </label>
            <input
              v-model="form.password"
              type="password"
              class="w-full px-4 py-3 text-sm outline-none"
              :class="inputClass"
              placeholder="Enter your password"
              required
            />
          </div>

          <div
            v-if="pendingActivation"
            class="rounded-2xl border p-4 space-y-3"
            :class="noticeBannerClass"
          >
            <p class="text-sm">
              Your verified profile was found. Activate your profile on
              <strong>{{ company?.name }}</strong> to continue.
            </p>
            <button
              type="button"
              class="w-full px-5 py-3 text-sm cursor-pointer disabled:opacity-50"
              :class="buttonClass"
              :disabled="loading"
              @click="activateAndSignIn"
            >
              {{ loading ? 'Activating...' : `Activate & Sign in to ${company?.name || 'Portal'}` }}
            </button>
          </div>

          <div
            v-else-if="profileChoices.length > 0"
            class="rounded-2xl border p-4 space-y-3"
            :class="profile.dividerClass"
          >
            <p class="text-sm font-semibold" :class="profile.headingClass">
              Select which profile to open:
            </p>
            <div class="space-y-2">
              <button
                v-for="choice in profileChoices"
                :key="choice.employee_profile_id"
                type="button"
                class="w-full text-left px-4 py-3 border transition flex items-center justify-between cursor-pointer"
                :class="[cardClass, profile.cardHoverClass]"
                @click="selectProfile(choice.employee_profile_id)"
              >
                <span class="font-medium" :class="profile.headingClass">{{ choice.headline }}</span>
                <span class="text-xs font-mono" :class="profile.mutedTextClass">
                  {{ choice.employee_code }}
                </span>
              </button>
            </div>
          </div>

          <button
            v-else
            type="submit"
            class="w-full px-5 py-3.5 text-sm cursor-pointer disabled:opacity-50"
            :class="buttonClass"
            :style="buttonStyle"
            :disabled="loading"
          >
            {{ loading ? 'Signing in...' : buttonText || 'Sign in' }}
          </button>
        </form>
      </div>
    </component>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import SocialAuthButtons from '~/components/portal/SocialAuthButtons.vue';

definePageMeta({
  layout: false,
});

const route = useRoute();
const { company, authSettings, resolveThemeComponent } = useThemeConfig();
const { login, loading, authError, token } = useEmployeeAuth();

const {
  buttonText,
  buttonStyle,
  profile,
  cardClass,
  inputClass,
  buttonClass,
  errorBannerClass,
  noticeBannerClass,
} = useResolvedSectionTheme('employee-login', {
  button_text: 'Sign in',
});

const safeRedirectTarget = computed(() => {
  const q = typeof route.query.redirect === 'string' ? route.query.redirect : '';
  return q.startsWith('/') && !q.startsWith('//') ? q : '/employee/dashboard';
});

if (token.value) {
  await navigateTo(safeRedirectTarget.value);
}

const loginLayout = computed(() => resolveThemeComponent('employee-login'));

const form = reactive({
  email: '',
  password: '',
});
const pendingActivation = ref(false);
const approvalNotice = ref<string | null>(null);
const profileChoices = ref<
  Array<{
    employee_profile_id: number;
    employee_code: string;
    headline: string;
    public_slug: string;
  }>
>([]);

const handleLoginResponse = async (response: any) => {
  if (response?.requires_approval) {
    pendingActivation.value = false;
    approvalNotice.value =
      response?.message || 'Your membership request is pending company administrator approval.';
    return;
  }

  if (response?.requires_profile_selection && response?.data?.profiles) {
    profileChoices.value = response.data.profiles;
    return;
  }

  if (response?.data?.needs_resume_onboarding) {
    await navigateTo('/employee/onboarding-resume');
    return;
  }

  await navigateTo(safeRedirectTarget.value);
};

const submitLogin = async () => {
  pendingActivation.value = false;
  approvalNotice.value = null;
  profileChoices.value = [];

  try {
    const response = await login({ ...form });
    await handleLoginResponse(response);
  } catch (err: any) {
    if (err?.data?.error_code === 'ACCOUNT_NOT_LINKED_TO_PORTAL') {
      pendingActivation.value = true;
    }
  }
};

const activateAndSignIn = async () => {
  const response = await login({ ...form, activate_portal: true });
  await handleLoginResponse(response);
};

const selectProfile = async (employeeProfileId: number) => {
  const response = await login({ ...form, employee_profile_id: employeeProfileId });
  await handleLoginResponse(response);
};

useHead({
  title: 'Candidate Login',
});
</script>
