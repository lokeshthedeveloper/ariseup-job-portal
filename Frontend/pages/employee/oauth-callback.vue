<template>
  <NuxtLayout name="theme">
    <component
      :is="loginLayout"
      :company="company"
      title="Social Sign-In Verification"
      subtitle="Completing your authenticated candidate session."
    >
      <div class="space-y-5">
        <div v-if="errorMsg" :class="errorBannerClass">
          {{ errorMsg }}
        </div>

        <div v-if="requiresLinking" class="space-y-4">
          <p class="text-sm" :class="profile.bodyTextClass">
            An existing candidate account matches your social login email. Enter your existing
            account password or verify via OTP before linking this login method.
          </p>

          <form class="space-y-4" @submit.prevent="submitVerification">
            <div>
              <label class="mb-1 block text-xs font-semibold" :class="profile.bodyTextClass">
                Existing Password
              </label>
              <input
                v-model="linkForm.password"
                type="password"
                class="w-full px-3.5 py-2.5 text-sm outline-none"
                :class="inputClass"
                placeholder="Enter existing password (or use OTP below)"
              />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="mb-1 block text-xs font-semibold" :class="profile.bodyTextClass">
                  Or OTP Code
                </label>
                <input
                  v-model="linkForm.otp"
                  type="text"
                  maxlength="6"
                  class="w-full px-3.5 py-2.5 text-sm outline-none"
                  :class="inputClass"
                  placeholder="6-digit OTP"
                />
              </div>
              <div>
                <label class="mb-1 block text-xs font-semibold" :class="profile.bodyTextClass">
                  OTP Channel
                </label>
                <select
                  v-model="linkForm.otp_type"
                  class="w-full px-3.5 py-2.5 text-sm outline-none"
                  :class="inputClass"
                >
                  <option value="email">Email OTP</option>
                  <option value="phone">Mobile OTP</option>
                </select>
              </div>
            </div>

            <button
              type="submit"
              class="w-full px-5 py-3 text-sm cursor-pointer disabled:opacity-50"
              :class="buttonClass"
              :disabled="loading"
            >
              {{ loading ? 'Verifying...' : 'Verify & Link Social Account' }}
            </button>
          </form>
        </div>

        <div v-else class="p-6 text-center space-y-2">
          <p class="text-sm font-semibold" :class="profile.headingClass">
            Completing authentication...
          </p>
          <NuxtLink
            to="/employee/login"
            class="inline-block text-xs underline"
            :class="profile.mutedTextClass"
          >
            Back to Candidate Login
          </NuxtLink>
        </div>
      </div>
    </component>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';

definePageMeta({
  layout: false,
});

const route = useRoute();
const { company, resolveThemeComponent } = useThemeConfig();
const { exchangeSocialCode, verifySocialLink, loading, authError } = useEmployeeAuth();
const { profile, inputClass, buttonClass, errorBannerClass } =
  useResolvedSectionTheme('employee-login');

const loginLayout = computed(() => resolveThemeComponent('employee-login'));
const requiresLinking = ref(false);
const errorMsg = ref<string | null>(null);
const linkForm = reactive({
  linking_token: '',
  password: '',
  otp: '',
  otp_type: 'email' as 'email' | 'phone',
});

onMounted(async () => {
  const oauthCode = typeof route.query.oauth_code === 'string' ? route.query.oauth_code : '';
  const needsResume = route.query.needs_resume_onboarding === '1';
  const reqLink = route.query.requires_account_linking === '1';
  const lToken = typeof route.query.linking_token === 'string' ? route.query.linking_token : '';
  const oauthError = typeof route.query.oauth_error === 'string' ? route.query.oauth_error : '';

  if (reqLink && lToken) {
    requiresLinking.value = true;
    linkForm.linking_token = lToken;
    errorMsg.value = oauthError || null;
    return;
  }

  if (oauthError && !oauthCode) {
    errorMsg.value = oauthError;
    return;
  }

  if (oauthCode) {
    try {
      const res = await exchangeSocialCode(oauthCode);
      if (res?.data?.needs_resume_onboarding ?? needsResume) {
        await navigateTo('/employee/onboarding-resume');
        return;
      }
      await navigateTo('/employee/dashboard');
    } catch (err: any) {
      errorMsg.value =
        err?.data?.message || authError.value || 'Social sign-in expired. Please try again.';
    }
  }
});

const submitVerification = async () => {
  errorMsg.value = null;
  try {
    const res = await verifySocialLink({
      linking_token: linkForm.linking_token,
      password: linkForm.password || undefined,
      otp: linkForm.otp || undefined,
      otp_type: linkForm.otp_type,
    });
    if (res?.data?.needs_resume_onboarding) {
      await navigateTo('/employee/onboarding-resume');
      return;
    }
    await navigateTo('/employee/dashboard');
  } catch (err: any) {
    errorMsg.value = err?.data?.message || authError.value || 'Verification failed.';
  }
};

useHead({ title: 'Social Login Verification' });
</script>
