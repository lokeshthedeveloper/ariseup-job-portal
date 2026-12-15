<template>
  <NuxtLayout name="theme">
    <EmployerAuthShell
      component-slug="employer-registration"
      title="Employer Registration"
      subtitle="Create your hiring account to post jobs, screen candidates, and manage your team."
      badge="Employer Onboarding"
    >
      <template #default="{ profile, inputClass, selectClass, buttonClass }">
        <div class="space-y-6">
          <ThemeAlertBanner variant="error" :message="errorMsg" />
          <ThemeAlertBanner variant="success" :message="otpNotice" />

          <form class="space-y-4" @submit.prevent="handleRegister">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-semibold mb-1" :class="profile.bodyTextClass">
                  Contact Full Name *
                </label>
                <input
                  v-model="form.fullname"
                  type="text"
                  required
                  placeholder="Priya Sharma"
                  class="w-full px-4 py-2.5 text-sm"
                  :class="inputClass"
                />
                <p v-if="fieldErrors.fullname" class="mt-1 text-xs text-rose-500">
                  {{ fieldErrors.fullname[0] }}
                </p>
              </div>
              <div>
                <label class="block text-sm font-semibold mb-1" :class="profile.bodyTextClass">
                  Company / Organization Name *
                </label>
                <input
                  v-model="form.company_name"
                  type="text"
                  required
                  placeholder="Acme Tech Pvt Ltd"
                  class="w-full px-4 py-2.5 text-sm"
                  :class="inputClass"
                />
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-semibold mb-1" :class="profile.bodyTextClass">
                  Employer Type *
                </label>
                <select
                  v-model="form.company_type"
                  class="w-full px-4 py-2.5 text-sm"
                  :class="selectClass"
                >
                  <option value="company">Direct Company</option>
                  <option value="consultancy">Recruitment Consultancy</option>
                </select>
              </div>
              <div>
                <label class="block text-sm font-semibold mb-1" :class="profile.bodyTextClass">
                  Industry
                </label>
                <select
                  v-model="form.industry_id"
                  class="w-full px-4 py-2.5 text-sm"
                  :class="selectClass"
                >
                  <option :value="null">Select Industry</option>
                  <option v-for="ind in industries" :key="ind.id" :value="ind.id">
                    {{ ind.name }}
                  </option>
                </select>
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-semibold mb-1" :class="profile.bodyTextClass">
                  Work Email *
                </label>
                <div class="flex gap-2">
                  <input
                    v-model="form.email"
                    type="email"
                    required
                    placeholder="hr@company.com"
                    class="w-full px-4 py-2.5 text-sm"
                    :class="inputClass"
                  />
                  <button
                    type="button"
                    :disabled="!form.email || sendingOtp"
                    class="px-3 py-2 text-xs shrink-0 disabled:opacity-50"
                    :class="profile.outlineBtnClass"
                    @click="triggerSendOtp('email')"
                  >
                    {{ sendingOtp ? '...' : 'Send OTP' }}
                  </button>
                </div>
                <p v-if="fieldErrors.email" class="mt-1 text-xs text-rose-500">
                  {{ fieldErrors.email[0] }}
                </p>
              </div>
              <div>
                <label class="block text-sm font-semibold mb-1" :class="profile.bodyTextClass">
                  Mobile Number *
                </label>
                <input
                  v-model="form.mobile_number"
                  type="tel"
                  required
                  placeholder="+91 9876543210"
                  class="w-full px-4 py-2.5 text-sm"
                  :class="inputClass"
                />
                <p v-if="fieldErrors.mobile_number" class="mt-1 text-xs text-rose-500">
                  {{ fieldErrors.mobile_number[0] }}
                </p>
              </div>
            </div>

            <div
              v-if="otpSent"
              class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4"
              :class="profile.subPanelClass"
            >
              <ThemeOtpInput
                v-model="form.otp"
                :length="6"
                label="Verification OTP Code"
                hint="Optional verification confirms your work email upon registration."
              />
              <p v-if="fieldErrors.otp" class="text-xs text-rose-500">
                {{ fieldErrors.otp[0] }}
              </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
              <div>
                <label class="block text-xs font-semibold mb-1" :class="profile.bodyTextClass"
                  >Country</label
                >
                <select
                  v-model="form.country_id"
                  class="w-full px-3 py-2.5 text-sm"
                  :class="selectClass"
                  @change="onCountryChange"
                >
                  <option :value="null">Country</option>
                  <option v-for="c in countries" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
              </div>
              <div>
                <label class="block text-xs font-semibold mb-1" :class="profile.bodyTextClass"
                  >State</label
                >
                <select
                  v-model="form.state_id"
                  :disabled="!form.country_id"
                  class="w-full px-3 py-2.5 text-sm disabled:opacity-50"
                  :class="selectClass"
                  @change="onStateChange"
                >
                  <option :value="null">State</option>
                  <option v-for="s in states" :key="s.id" :value="s.id">{{ s.name }}</option>
                </select>
              </div>
              <div>
                <label class="block text-xs font-semibold mb-1" :class="profile.bodyTextClass"
                  >District</label
                >
                <select
                  v-model="form.district_id"
                  :disabled="!form.state_id"
                  class="w-full px-3 py-2.5 text-sm disabled:opacity-50"
                  :class="selectClass"
                  @change="onDistrictChange"
                >
                  <option :value="null">District</option>
                  <option v-for="d in districts" :key="d.id" :value="d.id">{{ d.name }}</option>
                </select>
              </div>
              <div>
                <label class="block text-xs font-semibold mb-1" :class="profile.bodyTextClass"
                  >City</label
                >
                <select
                  v-model="form.city_id"
                  :disabled="!form.district_id && !form.state_id"
                  class="w-full px-3 py-2.5 text-sm disabled:opacity-50"
                  :class="selectClass"
                >
                  <option :value="null">City</option>
                  <option v-for="ct in cities" :key="ct.id" :value="ct.id">{{ ct.name }}</option>
                </select>
              </div>
            </div>

            <div>
              <label class="block text-sm font-semibold mb-1" :class="profile.bodyTextClass"
                >Office Address</label
              >
              <input
                v-model="form.address"
                type="text"
                placeholder="Street address, suite, pin code"
                class="w-full px-4 py-2.5 text-sm"
                :class="inputClass"
              />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-semibold mb-1" :class="profile.bodyTextClass"
                  >Password *</label
                >
                <input
                  v-model="form.password"
                  type="password"
                  required
                  minlength="8"
                  placeholder="Minimum 8 characters"
                  class="w-full px-4 py-2.5 text-sm"
                  :class="inputClass"
                />
                <p v-if="fieldErrors.password" class="mt-1 text-xs text-rose-500">
                  {{ fieldErrors.password[0] }}
                </p>
              </div>
              <div>
                <label class="block text-sm font-semibold mb-1" :class="profile.bodyTextClass">
                  Confirm Password *
                </label>
                <input
                  v-model="form.password_confirmation"
                  type="password"
                  required
                  minlength="8"
                  placeholder="Confirm password"
                  class="w-full px-4 py-2.5 text-sm"
                  :class="inputClass"
                />
              </div>
            </div>

            <label
              class="flex items-start gap-2.5 pt-2 text-sm cursor-pointer"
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
                I agree to the
                <NuxtLink
                  to="/pages/terms"
                  class="hover:underline font-medium"
                  :class="profile.isDark ? 'text-primary-400' : 'text-primary-600'"
                >
                  Terms of Service
                </NuxtLink>
                and employer hiring guidelines for {{ company?.name || 'this portal' }}.
              </span>
            </label>

            <button
              type="submit"
              :disabled="loading"
              class="w-full py-3 text-sm disabled:opacity-60"
              :class="buttonClass"
            >
              {{ loading ? 'Creating Account...' : 'Create Employer Account' }}
            </button>
          </form>

          <div class="space-y-3 pt-4 border-t" :class="profile.dividerClass">
            <p
              class="text-xs text-center uppercase tracking-wider font-semibold"
              :class="profile.mutedTextClass"
            >
              Quick Signup With
            </p>
            <div class="grid grid-cols-3 gap-2">
              <a
                :href="socialUrl('google')"
                class="py-2 text-center text-xs transition"
                :class="profile.outlineBtnClass"
              >
                Google
              </a>
              <a
                :href="socialUrl('linkedin')"
                class="py-2 text-center text-xs transition"
                :class="profile.outlineBtnClass"
              >
                LinkedIn
              </a>
              <a
                :href="socialUrl('facebook')"
                class="py-2 text-center text-xs transition"
                :class="profile.outlineBtnClass"
              >
                Facebook
              </a>
            </div>
          </div>

          <p class="text-center text-sm" :class="profile.mutedTextClass">
            Already registered as an employer?
            <NuxtLink
              to="/employer/login"
              class="hover:underline font-semibold"
              :class="profile.isDark ? 'text-primary-400' : 'text-primary-600'"
            >
              Sign In
            </NuxtLink>
          </p>
        </div>
      </template>
    </EmployerAuthShell>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import ThemeOtpInput from '~/components/ui/ThemeOtpInput.vue';
import EmployerAuthShell from '~/components/website/EmployerAuthShell.vue';
import { getApiBaseUrl, getCurrentHostname, portalFetch } from '~/utils/api';

const { company } = useThemeConfig();
const { register, sendOtp, loading } = useEmployerAuth();

definePageMeta({
  layout: false,
});

interface MasterOption {
  id: number;
  name: string;
}

const form = reactive({
  fullname: '',
  company_name: '',
  company_type: 'company',
  industry_id: null as number | null,
  email: '',
  mobile_number: '',
  otp: '',
  otp_type: 'email' as 'email' | 'phone',
  country_id: null as number | null,
  state_id: null as number | null,
  district_id: null as number | null,
  city_id: null as number | null,
  address: '',
  password: '',
  password_confirmation: '',
  terms_accepted: false,
});

const industries = ref<MasterOption[]>([]);
const countries = ref<MasterOption[]>([]);
const states = ref<MasterOption[]>([]);
const districts = ref<MasterOption[]>([]);
const cities = ref<MasterOption[]>([]);

const sendingOtp = ref(false);
const otpSent = ref(false);
const otpNotice = ref<string | null>(null);
const errorMsg = ref<string | null>(null);
const fieldErrors = ref<Record<string, string[]>>({});

const socialUrl = (provider: string) => {
  const apiBase = getApiBaseUrl().replace(/\/$/, '');
  const hostname = getCurrentHostname();
  const redirectTo = import.meta.client
    ? `${window.location.origin}/employer/login`
    : '/employer/login';
  return `${apiBase}/auth/${provider}/redirect?persona=employer&hostname=${encodeURIComponent(hostname)}&redirect_to=${encodeURIComponent(redirectTo)}`;
};

const loadMasterList = async (path: string) => {
  try {
    const res = await portalFetch<{ data?: MasterOption[] }>(path);
    return Array.isArray(res?.data) ? res.data : [];
  } catch {
    return [];
  }
};

const onCountryChange = async () => {
  form.state_id = null;
  form.district_id = null;
  form.city_id = null;
  states.value = form.country_id
    ? await loadMasterList(`/api/master/states/country/${form.country_id}`)
    : [];
  districts.value = [];
  cities.value = [];
};

const onStateChange = async () => {
  form.district_id = null;
  form.city_id = null;
  districts.value = form.state_id
    ? await loadMasterList(`/api/master/districts/state/${form.state_id}`)
    : [];
  cities.value = form.state_id
    ? await loadMasterList(`/api/master/cities/state/${form.state_id}`)
    : [];
};

const onDistrictChange = async () => {
  form.city_id = null;
  if (form.district_id) {
    cities.value = await loadMasterList(`/api/master/cities/district/${form.district_id}`);
  } else if (form.state_id) {
    cities.value = await loadMasterList(`/api/master/cities/state/${form.state_id}`);
  } else {
    cities.value = [];
  }
};

const triggerSendOtp = async (type: 'email' | 'phone') => {
  const identifier = type === 'email' ? form.email : form.mobile_number;
  if (!identifier) return;
  sendingOtp.value = true;
  otpNotice.value = null;
  try {
    const res: any = await sendOtp(identifier, type);
    form.otp_type = type;
    otpSent.value = true;
    otpNotice.value = res?.dev_otp
      ? `${res.message} (Dev OTP: ${res.dev_otp})`
      : res?.message || 'Verification OTP sent.';
  } catch (err: any) {
    errorMsg.value = err?.data?.message || 'Unable to send OTP.';
  } finally {
    sendingOtp.value = false;
  }
};

const handleRegister = async () => {
  errorMsg.value = null;
  fieldErrors.value = {};
  try {
    await register({
      ...form,
      otp: form.otp || undefined,
    });
    await navigateTo('/employer/dashboard');
  } catch (err: any) {
    if (err?.data?.errors) {
      fieldErrors.value = err.data.errors;
    }
    errorMsg.value = err?.data?.message || 'Please fix the highlighted fields and try again.';
  }
};

onMounted(async () => {
  const [indList, cList] = await Promise.all([
    loadMasterList('/api/master/industries/active'),
    loadMasterList('/api/master/countries/active'),
  ]);
  industries.value = indList;
  countries.value = cList;
});

useHead({
  title: computed(() => `Employer Registration - ${company.value?.name || 'Job Portal'}`),
});
</script>
