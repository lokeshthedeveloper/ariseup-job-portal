<template>
  <NuxtLayout name="theme">
    <EmployerDashboardShell
      page-title="Employer Company Profile"
      page-subtitle="Customize your organization logo, hiring description, website, and location."
    >
      <template
        #default="{ profile, cardClass, inputClass, selectClass, textareaClass, buttonClass }"
      >
        <ThemeAlertBanner variant="success" :message="successMsg" />
        <ThemeAlertBanner variant="error" :message="errorMsg" />

        <form class="space-y-6" @submit.prevent="saveProfile">
          <!-- Top Flotta Action Bar -->
          <div
            class="p-4 sm:p-5 flex flex-wrap items-center justify-between gap-3"
            :class="cardClass"
          >
            <div>
              <h2 class="text-base sm:text-lg" :class="profile.headingClass">
                {{ form.company_name || form.fullname || 'New Organization Profile' }}
              </h2>
              <p class="text-xs" :class="profile.mutedTextClass">
                Manage company branding, location hierarchy, and public social links.
              </p>
            </div>
            <div class="flex items-center gap-2.5">
              <NuxtLink
                to="/employer/dashboard"
                class="px-4 py-2 text-xs sm:text-sm"
                :class="profile.outlineBtnClass"
              >
                Cancel
              </NuxtLink>
              <button
                type="submit"
                :disabled="saving"
                class="px-5 py-2 text-xs sm:text-sm disabled:opacity-60"
                :class="buttonClass"
              >
                {{ saving ? 'Saving Changes...' : 'Save Changes' }}
              </button>
            </div>
          </div>

          <!-- Two-Zone Flotta Form Grid (Sidebar Left on Classic/Bold/Professional/Corporate, Right Elsewhere) -->
          <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
            <div class="xl:col-span-8 p-6 md:p-8 space-y-6" :class="cardClass">
              <div class="space-y-4">
                <h3
                  class="text-sm font-bold uppercase tracking-wider border-b pb-2.5"
                  :class="[profile.headingClass, profile.dividerClass]"
                >
                  Basic Organization Information
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                  <div>
                    <label class="block text-sm font-semibold mb-1" :class="profile.bodyTextClass">
                      Contact Name *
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
                    <label class="block text-sm font-semibold mb-1" :class="profile.bodyTextClass">
                      Employer / Company Name
                    </label>
                    <input
                      v-model="form.company_name"
                      type="text"
                      class="w-full px-4 py-2.5 text-sm"
                      :class="inputClass"
                    />
                  </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                  <div>
                    <label class="block text-sm font-semibold mb-1" :class="profile.bodyTextClass">
                      Account Type *
                    </label>
                    <select
                      v-model="form.company_type"
                      class="w-full px-4 py-2.5 text-sm"
                      :class="selectClass"
                    >
                      <option value="company">Company</option>
                      <option value="consultancy">Consultancy</option>
                      <option value="agency">Recruitment Agency</option>
                      <option value="startup">Startup</option>
                      <option value="personal">Personal / Individual Recruiter</option>
                      <option value="institution">Institute / Organization</option>
                    </select>
                  </div>
                  <div>
                    <label class="block text-sm font-semibold mb-1" :class="profile.bodyTextClass">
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
                  <div>
                    <label class="block text-sm font-semibold mb-1" :class="profile.bodyTextClass">
                      Industry
                    </label>
                    <ThemeSearchableSelect
                      v-model="form.industry_id"
                      :options="industries"
                      placeholder="Search & select industry..."
                      empty-label="Select Industry"
                      :empty-value="null"
                      :select-class="`w-full px-4 py-2.5 text-sm ${selectClass}`"
                    />
                  </div>
                </div>

                <div>
                  <label class="block text-sm font-semibold mb-1" :class="profile.bodyTextClass">
                    Website
                  </label>
                  <input
                    v-model="form.website"
                    type="url"
                    placeholder="https://company.com"
                    class="w-full px-4 py-2.5 text-sm"
                    :class="inputClass"
                  />
                </div>

                <div>
                  <label class="block text-sm font-semibold mb-1" :class="profile.bodyTextClass">
                    About Employer
                  </label>
                  <textarea
                    v-model="form.description"
                    rows="4"
                    placeholder="Tell candidates about your team, culture, and work..."
                    class="w-full px-4 py-2.5 text-sm"
                    :class="textareaClass"
                  />
                </div>
              </div>

              <div class="space-y-4 pt-2 border-t" :class="profile.dividerClass">
                <h3
                  class="text-sm font-bold uppercase tracking-wider pb-1"
                  :class="profile.headingClass"
                >
                  Location &amp; Address
                </h3>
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
                      class="w-full px-3 py-2.5 text-sm"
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
                      class="w-full px-3 py-2.5 text-sm"
                      :class="selectClass"
                      @change="onDistrictChange"
                    >
                      <option :value="null">District</option>
                      <option v-for="d in districts" :key="d.id" :value="d.id">
                        {{ d.name }}
                      </option>
                    </select>
                  </div>
                  <div>
                    <label class="block text-xs font-semibold mb-1" :class="profile.bodyTextClass"
                      >City</label
                    >
                    <select
                      v-model="form.city_id"
                      class="w-full px-3 py-2.5 text-sm"
                      :class="selectClass"
                    >
                      <option :value="null">City</option>
                      <option v-for="ct in cities" :key="ct.id" :value="ct.id">
                        {{ ct.name }}
                      </option>
                    </select>
                  </div>
                </div>

                <div>
                  <label class="block text-sm font-semibold mb-1" :class="profile.bodyTextClass"
                    >Address</label
                  >
                  <input
                    v-model="form.address"
                    type="text"
                    class="w-full px-4 py-2.5 text-sm"
                    :class="inputClass"
                  />
                </div>
              </div>

              <div class="space-y-4 pt-2 border-t" :class="profile.dividerClass">
                <h3
                  class="text-sm font-bold uppercase tracking-wider pb-1"
                  :class="profile.headingClass"
                >
                  Social Channels
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                  <div>
                    <label class="block text-sm font-semibold mb-1" :class="profile.bodyTextClass"
                      >LinkedIn URL</label
                    >
                    <input
                      v-model="form.social_media_links.linkedin"
                      type="url"
                      placeholder="https://linkedin.com/company/..."
                      class="w-full px-4 py-2.5 text-sm"
                      :class="inputClass"
                    />
                  </div>
                  <div>
                    <label class="block text-sm font-semibold mb-1" :class="profile.bodyTextClass"
                      >X / Twitter URL</label
                    >
                    <input
                      v-model="form.social_media_links.twitter"
                      type="url"
                      placeholder="https://x.com/..."
                      class="w-full px-4 py-2.5 text-sm"
                      :class="inputClass"
                    />
                  </div>
                </div>
              </div>

              <div class="pt-2">
                <button
                  type="submit"
                  :disabled="saving"
                  class="px-6 py-3 text-sm disabled:opacity-60"
                  :class="buttonClass"
                >
                  {{ saving ? 'Saving Changes...' : 'Save Employer Profile' }}
                </button>
              </div>
            </div>

            <!-- Upload & Media Panel -->
            <div
              class="xl:col-span-4 space-y-5"
              :class="
                ['classic', 'bold', 'professional', 'corporate-theme'].includes(profile.slug)
                  ? 'xl:order-first'
                  : ''
              "
            >
              <div class="p-6 space-y-4" :class="cardClass">
                <ThemeFileDropzone
                  label="Company Brand Logo"
                  subtitle="PNG, JPG, or SVG (max. 3 MB)"
                  max-size-hint="Max 3 MB"
                  accept="image/*"
                  action-label="Click to upload or drag & drop"
                  browse-label="Attach Logo"
                  :uploading="uploadingLogo"
                  :preview-image-url="logoPreview"
                  :current-file-name="logoPreview ? 'company-brand-logo' : null"
                  :current-file-url="logoPreview"
                  file-meta-text="Displayed on jobs & /companies"
                  @select="handleLogoFile"
                />
              </div>

              <div class="p-6 space-y-3" :class="cardClass">
                <p :class="profile.kickerClass">Public Preview Summary</p>
                <p class="text-base font-bold" :class="profile.headingClass">
                  {{ form.company_name || form.fullname || 'Your Company' }}
                </p>
                <p class="text-xs capitalize" :class="profile.mutedTextClass">
                  {{ form.company_type }} &bull; {{ form.website || 'No website linked' }}
                </p>
              </div>
            </div>
          </div>
        </form>
      </template>
    </EmployerDashboardShell>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import ThemeAlertBanner from '~/components/ui/ThemeAlertBanner.vue';
import ThemeFileDropzone from '~/components/ui/ThemeFileDropzone.vue';
import ThemeSearchableSelect from '~/components/ui/ThemeSearchableSelect.vue';
import EmployerDashboardShell from '~/components/website/EmployerDashboardShell.vue';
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

const handleLogoFile = async (file: File) => {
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
