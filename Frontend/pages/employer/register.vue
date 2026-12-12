<template>
  <NuxtLayout name="theme">
    <section
      class="min-h-[calc(100vh-10rem)] flex items-center justify-center bg-slate-50 py-14 px-4"
    >
      <div
        class="w-full max-w-2xl bg-white rounded-2xl border border-slate-200 shadow-lg p-8 space-y-6"
      >
        <div class="text-center space-y-2">
          <p class="text-xs font-bold uppercase tracking-wider text-primary-600">
            {{ company?.name || 'Employer Portal' }}
          </p>
          <h1 class="text-3xl font-extrabold text-slate-900">Employer Registration</h1>
          <p class="text-sm text-slate-600">
            Create your hiring account to post jobs, screen candidates, and manage your team.
          </p>
        </div>

        <div
          v-if="errorMsg"
          class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm font-medium"
        >
          {{ errorMsg }}
        </div>
        <div
          v-if="otpNotice"
          class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium"
        >
          {{ otpNotice }}
        </div>

        <form @submit.prevent="handleRegister" class="space-y-4">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-semibold text-slate-700 mb-1"
                >Contact Full Name *</label
              >
              <input
                v-model="form.fullname"
                type="text"
                required
                placeholder="Priya Sharma"
                class="w-full px-4 py-2.5 border border-slate-300 rounded-xl text-slate-900 focus:ring-2 focus:ring-primary-500 focus:outline-none"
              />
              <p v-if="fieldErrors.fullname" class="mt-1 text-xs text-red-600">
                {{ fieldErrors.fullname[0] }}
              </p>
            </div>
            <div>
              <label class="block text-sm font-semibold text-slate-700 mb-1"
                >Company / Organization Name *</label
              >
              <input
                v-model="form.company_name"
                type="text"
                required
                placeholder="Acme Tech Pvt Ltd"
                class="w-full px-4 py-2.5 border border-slate-300 rounded-xl text-slate-900 focus:ring-2 focus:ring-primary-500 focus:outline-none"
              />
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-semibold text-slate-700 mb-1">Employer Type *</label>
              <select
                v-model="form.company_type"
                class="w-full px-4 py-2.5 border border-slate-300 rounded-xl text-slate-900 bg-white focus:ring-2 focus:ring-primary-500 focus:outline-none"
              >
                <option value="company">Direct Company</option>
                <option value="consultancy">Recruitment Consultancy</option>
              </select>
            </div>
            <div>
              <label class="block text-sm font-semibold text-slate-700 mb-1">Industry</label>
              <select
                v-model="form.industry_id"
                class="w-full px-4 py-2.5 border border-slate-300 rounded-xl text-slate-900 bg-white focus:ring-2 focus:ring-primary-500 focus:outline-none"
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
              <label class="block text-sm font-semibold text-slate-700 mb-1">Work Email *</label>
              <div class="flex gap-2">
                <input
                  v-model="form.email"
                  type="email"
                  required
                  placeholder="hr@company.com"
                  class="w-full px-4 py-2.5 border border-slate-300 rounded-xl text-slate-900 focus:ring-2 focus:ring-primary-500 focus:outline-none"
                />
                <button
                  type="button"
                  :disabled="!form.email || sendingOtp"
                  @click="triggerSendOtp('email')"
                  class="px-3 py-2 rounded-xl border border-primary-300 text-primary-700 text-xs font-semibold hover:bg-primary-50 shrink-0 cursor-pointer disabled:opacity-50"
                >
                  {{ sendingOtp ? '...' : 'Send OTP' }}
                </button>
              </div>
              <p v-if="fieldErrors.email" class="mt-1 text-xs text-red-600">
                {{ fieldErrors.email[0] }}
              </p>
            </div>
            <div>
              <label class="block text-sm font-semibold text-slate-700 mb-1">Mobile Number *</label>
              <input
                v-model="form.mobile_number"
                type="tel"
                required
                placeholder="+91 9876543210"
                class="w-full px-4 py-2.5 border border-slate-300 rounded-xl text-slate-900 focus:ring-2 focus:ring-primary-500 focus:outline-none"
              />
              <p v-if="fieldErrors.mobile_number" class="mt-1 text-xs text-red-600">
                {{ fieldErrors.mobile_number[0] }}
              </p>
            </div>
          </div>

          <div
            v-if="otpSent"
            class="grid grid-cols-1 sm:grid-cols-2 gap-4 p-4 rounded-xl bg-slate-50 border border-slate-200"
          >
            <div>
              <label class="block text-xs font-bold uppercase text-slate-600 mb-1"
                >Verification OTP Code</label
              >
              <input
                v-model="form.otp"
                type="text"
                maxlength="6"
                placeholder="Enter OTP"
                class="w-full px-3 py-2 border border-slate-300 rounded-xl text-slate-900 bg-white"
              />
              <p v-if="fieldErrors.otp" class="mt-1 text-xs text-red-600">
                {{ fieldErrors.otp[0] }}
              </p>
            </div>
            <div class="flex items-end text-xs text-slate-500 pb-2">
              Optional verification now confirms your work email upon registration.
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Country</label>
              <select
                v-model="form.country_id"
                @change="onCountryChange"
                class="w-full px-3 py-2.5 border border-slate-300 rounded-xl text-sm bg-white"
              >
                <option :value="null">Country</option>
                <option v-for="c in countries" :key="c.id" :value="c.id">{{ c.name }}</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">State</label>
              <select
                v-model="form.state_id"
                @change="onStateChange"
                :disabled="!form.country_id"
                class="w-full px-3 py-2.5 border border-slate-300 rounded-xl text-sm bg-white disabled:bg-slate-100"
              >
                <option :value="null">State</option>
                <option v-for="s in states" :key="s.id" :value="s.id">{{ s.name }}</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">District</label>
              <select
                v-model="form.district_id"
                @change="onDistrictChange"
                :disabled="!form.state_id"
                class="w-full px-3 py-2.5 border border-slate-300 rounded-xl text-sm bg-white disabled:bg-slate-100"
              >
                <option :value="null">District</option>
                <option v-for="d in districts" :key="d.id" :value="d.id">{{ d.name }}</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">City</label>
              <select
                v-model="form.city_id"
                :disabled="!form.district_id && !form.state_id"
                class="w-full px-3 py-2.5 border border-slate-300 rounded-xl text-sm bg-white disabled:bg-slate-100"
              >
                <option :value="null">City</option>
                <option v-for="ct in cities" :key="ct.id" :value="ct.id">{{ ct.name }}</option>
              </select>
            </div>
          </div>

          <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1">Office Address</label>
            <input
              v-model="form.address"
              type="text"
              placeholder="Street address, suite, pin code"
              class="w-full px-4 py-2.5 border border-slate-300 rounded-xl text-slate-900 focus:ring-2 focus:ring-primary-500 focus:outline-none"
            />
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-semibold text-slate-700 mb-1">Password *</label>
              <input
                v-model="form.password"
                type="password"
                required
                minlength="8"
                placeholder="Minimum 8 characters"
                class="w-full px-4 py-2.5 border border-slate-300 rounded-xl text-slate-900 focus:ring-2 focus:ring-primary-500 focus:outline-none"
              />
              <p v-if="fieldErrors.password" class="mt-1 text-xs text-red-600">
                {{ fieldErrors.password[0] }}
              </p>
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
                placeholder="Confirm password"
                class="w-full px-4 py-2.5 border border-slate-300 rounded-xl text-slate-900 focus:ring-2 focus:ring-primary-500 focus:outline-none"
              />
            </div>
          </div>

          <label class="flex items-start gap-2.5 pt-2 text-sm text-slate-700 cursor-pointer">
            <input
              v-model="form.terms_accepted"
              type="checkbox"
              required
              class="mt-1 rounded border-slate-300 text-primary-600 focus:ring-primary-500"
            />
            <span
              >I agree to the
              <NuxtLink to="/pages/terms" class="text-primary-600 hover:underline font-medium"
                >Terms of Service</NuxtLink
              >
              and employer hiring guidelines for {{ company?.name || 'this portal' }}.</span
            >
          </label>

          <button
            type="submit"
            :disabled="loading"
            class="w-full py-3 bg-primary-600 hover:bg-primary-700 disabled:opacity-60 text-white font-semibold rounded-xl transition cursor-pointer"
          >
            {{ loading ? 'Creating Account...' : 'Create Employer Account' }}
          </button>
        </form>

        <div class="space-y-3 pt-4 border-t border-slate-100">
          <p class="text-xs text-center text-slate-500 uppercase tracking-wider font-semibold">
            Quick Signup With
          </p>
          <div class="grid grid-cols-3 gap-2">
            <a
              :href="socialUrl('google')"
              class="py-2 text-center border border-slate-300 rounded-xl text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
              >Google</a
            >
            <a
              :href="socialUrl('linkedin')"
              class="py-2 text-center border border-slate-300 rounded-xl text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
              >LinkedIn</a
            >
            <a
              :href="socialUrl('facebook')"
              class="py-2 text-center border border-slate-300 rounded-xl text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
              >Facebook</a
            >
          </div>
        </div>

        <p class="text-center text-sm text-slate-600">
          Already registered as an employer?
          <NuxtLink to="/employer/login" class="text-primary-600 hover:underline font-semibold"
            >Sign In</NuxtLink
          >
        </p>
      </div>
    </section>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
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
