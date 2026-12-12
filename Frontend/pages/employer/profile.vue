<template>
  <NuxtLayout name="theme">
    <div class="py-10 bg-slate-50 min-h-[75vh]">
      <div class="container mx-auto px-4 max-w-4xl space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
          <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Employer Company Profile</h1>
            <p class="text-sm text-slate-600">
              Customize your organization logo, hiring description, website, and location.
            </p>
          </div>
          <NuxtLink
            to="/employer/dashboard"
            class="px-4 py-2 bg-white border border-slate-300 rounded-xl text-sm font-semibold text-slate-700 hover:bg-slate-50"
          >
            ← Back to Dashboard
          </NuxtLink>
        </div>

        <div
          v-if="successMsg"
          class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium"
        >
          {{ successMsg }}
        </div>
        <div
          v-if="errorMsg"
          class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm font-medium"
        >
          {{ errorMsg }}
        </div>

        <div
          class="bg-white rounded-2xl border border-slate-200 p-6 flex flex-wrap items-center justify-between gap-4 shadow-xs"
        >
          <div class="flex items-center gap-4">
            <img
              v-if="logoPreview"
              :src="logoPreview"
              alt="Employer Logo"
              class="w-16 h-16 rounded-xl object-cover border border-slate-200"
            />
            <div
              v-else
              class="w-16 h-16 rounded-xl bg-primary-50 text-primary-700 font-bold flex items-center justify-center text-lg"
            >
              {{ (form.company_name || form.fullname || 'EM').slice(0, 2).toUpperCase() }}
            </div>
            <div>
              <h2 class="font-bold text-slate-900">Company Logo</h2>
              <p class="text-xs text-slate-500">
                PNG or JPG up to 3 MB displayed on public job cards and /companies.
              </p>
            </div>
          </div>
          <label
            class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold rounded-xl cursor-pointer transition"
          >
            {{ uploadingLogo ? 'Uploading...' : 'Upload Logo' }}
            <input type="file" accept="image/*" class="hidden" @change="handleLogoUpload" />
          </label>
        </div>

        <form
          @submit.prevent="saveProfile"
          class="bg-white rounded-2xl border border-slate-200 p-6 md:p-8 shadow-xs space-y-5"
        >
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-semibold text-slate-700 mb-1">Contact Name *</label>
              <input
                v-model="form.fullname"
                type="text"
                required
                class="w-full px-4 py-2.5 border border-slate-300 rounded-xl"
              />
            </div>
            <div>
              <label class="block text-sm font-semibold text-slate-700 mb-1"
                >Employer / Company Name</label
              >
              <input
                v-model="form.company_name"
                type="text"
                class="w-full px-4 py-2.5 border border-slate-300 rounded-xl"
              />
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
              <label class="block text-sm font-semibold text-slate-700 mb-1">Employer Type *</label>
              <select
                v-model="form.company_type"
                class="w-full px-4 py-2.5 border border-slate-300 rounded-xl bg-white"
              >
                <option value="company">Company</option>
                <option value="consultancy">Consultancy</option>
              </select>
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
            <div>
              <label class="block text-sm font-semibold text-slate-700 mb-1">Industry</label>
              <select
                v-model="form.industry_id"
                class="w-full px-4 py-2.5 border border-slate-300 rounded-xl bg-white"
              >
                <option :value="null">Select Industry</option>
                <option v-for="ind in industries" :key="ind.id" :value="ind.id">
                  {{ ind.name }}
                </option>
              </select>
            </div>
          </div>

          <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1">Website</label>
            <input
              v-model="form.website"
              type="url"
              placeholder="https://company.com"
              class="w-full px-4 py-2.5 border border-slate-300 rounded-xl"
            />
          </div>

          <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1">About Employer</label>
            <textarea
              v-model="form.description"
              rows="4"
              placeholder="Tell candidates about your team, culture, and work..."
              class="w-full px-4 py-2.5 border border-slate-300 rounded-xl"
            ></textarea>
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
                class="w-full px-3 py-2.5 border border-slate-300 rounded-xl text-sm bg-white"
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
                class="w-full px-3 py-2.5 border border-slate-300 rounded-xl text-sm bg-white"
              >
                <option :value="null">District</option>
                <option v-for="d in districts" :key="d.id" :value="d.id">{{ d.name }}</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">City</label>
              <select
                v-model="form.city_id"
                class="w-full px-3 py-2.5 border border-slate-300 rounded-xl text-sm bg-white"
              >
                <option :value="null">City</option>
                <option v-for="ct in cities" :key="ct.id" :value="ct.id">{{ ct.name }}</option>
              </select>
            </div>
          </div>

          <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1">Address</label>
            <input
              v-model="form.address"
              type="text"
              class="w-full px-4 py-2.5 border border-slate-300 rounded-xl"
            />
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-semibold text-slate-700 mb-1">LinkedIn URL</label>
              <input
                v-model="form.social_media_links.linkedin"
                type="url"
                placeholder="https://linkedin.com/company/..."
                class="w-full px-4 py-2.5 border border-slate-300 rounded-xl"
              />
            </div>
            <div>
              <label class="block text-sm font-semibold text-slate-700 mb-1">X / Twitter URL</label>
              <input
                v-model="form.social_media_links.twitter"
                type="url"
                placeholder="https://x.com/..."
                class="w-full px-4 py-2.5 border border-slate-300 rounded-xl"
              />
            </div>
          </div>

          <div class="pt-3">
            <button
              type="submit"
              :disabled="saving"
              class="px-6 py-3 bg-primary-600 hover:bg-primary-700 disabled:opacity-60 text-white font-semibold rounded-xl transition cursor-pointer"
            >
              {{ saving ? 'Saving Changes...' : 'Save Employer Profile' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import { portalFetch } from '~/utils/api';

const { company } = useThemeConfig();
const { token, updateProfile, uploadLogo } = useEmployerAuth();

definePageMeta({
  layout: false,
  middleware: 'employer-auth',
});

interface MasterOption {
  id: number;
  name: string;
}

const form = reactive({
  fullname: '',
  company_name: '',
  company_type: 'company',
  mobile_number: '',
  website: '',
  description: '',
  industry_id: null as number | null,
  country_id: null as number | null,
  state_id: null as number | null,
  district_id: null as number | null,
  city_id: null as number | null,
  address: '',
  social_media_links: {
    linkedin: '',
    twitter: '',
    facebook: '',
    youtube: '',
  },
});

const logoPreview = ref<string | null>(null);
const uploadingLogo = ref(false);
const saving = ref(false);
const successMsg = ref<string | null>(null);
const errorMsg = ref<string | null>(null);

const industries = ref<MasterOption[]>([]);
const countries = ref<MasterOption[]>([]);
const states = ref<MasterOption[]>([]);
const districts = ref<MasterOption[]>([]);
const cities = ref<MasterOption[]>([]);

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
  cities.value = form.district_id
    ? await loadMasterList(`/api/master/cities/district/${form.district_id}`)
    : [];
};

const handleLogoUpload = async (event: Event) => {
  const input = event.target as HTMLInputElement;
  const file = input.files?.[0];
  if (!file) return;
  uploadingLogo.value = true;
  errorMsg.value = null;
  try {
    const res = await uploadLogo(file);
    logoPreview.value = res?.data?.logo_url || logoPreview.value;
    successMsg.value = 'Logo updated successfully.';
  } catch (err: any) {
    errorMsg.value = err?.data?.message || 'Unable to upload logo.';
  } finally {
    uploadingLogo.value = false;
  }
};

const saveProfile = async () => {
  saving.value = true;
  successMsg.value = null;
  errorMsg.value = null;
  try {
    await updateProfile({ ...form });
    successMsg.value = 'Employer profile saved successfully.';
  } catch (err: any) {
    errorMsg.value = err?.data?.message || 'Unable to save profile.';
  } finally {
    saving.value = false;
  }
};

onMounted(async () => {
  const [indList, cList, profRes] = await Promise.all([
    loadMasterList('/api/master/industries/active'),
    loadMasterList('/api/master/countries/active'),
    portalFetch<{ data: Record<string, any> }>('/api/employer/profile', { token: token.value }),
  ]);

  industries.value = indList;
  countries.value = cList;

  const p = profRes?.data;
  if (p) {
    form.fullname = p.fullname || '';
    form.company_name = p.company_name || '';
    form.company_type = p.company_type || 'company';
    form.mobile_number = p.mobile_number || '';
    form.website = p.website || '';
    form.description = p.description || '';
    form.industry_id = p.industry_id || null;
    form.country_id = p.country_id || null;
    form.state_id = p.state_id || null;
    form.district_id = p.district_id || null;
    form.city_id = p.city_id || null;
    form.address = p.address || '';
    form.social_media_links = {
      linkedin: p.social_media_links?.linkedin || '',
      twitter: p.social_media_links?.twitter || '',
      facebook: p.social_media_links?.facebook || '',
      youtube: p.social_media_links?.youtube || '',
    };
    logoPreview.value = p.logo_url || null;

    if (form.country_id)
      states.value = await loadMasterList(`/api/master/states/country/${form.country_id}`);
    if (form.state_id)
      districts.value = await loadMasterList(`/api/master/districts/state/${form.state_id}`);
    if (form.district_id)
      cities.value = await loadMasterList(`/api/master/cities/district/${form.district_id}`);
  }
});

useHead({
  title: computed(() => `Employer Profile - ${company.value?.name || 'Job Portal'}`),
});
</script>
