<template>
  <NuxtLayout name="theme">
    <div class="py-10 bg-slate-50 min-h-[75vh]" :class="getSectionFrameClass(layoutStructure)">
      <div :class="[getLayoutContainerClass(layoutStructure), 'space-y-6']">
        <div
          class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs flex flex-wrap justify-between items-center gap-3"
        >
          <div>
            <h1 class="text-2xl font-extrabold text-slate-900">{{ t('seekerTitle') }}</h1>
            <p class="text-xs text-slate-500">
              QR Token: <code>{{ form.qr_code_token || 'Generating...' }}</code>
            </p>
          </div>
          <div class="flex gap-2">
            <button
              type="button"
              @click="toggleLocale"
              class="px-3 py-1.5 bg-amber-100 text-amber-900 rounded-xl text-xs font-bold cursor-pointer"
            >
              {{ locale === 'en' ? 'हिंदी (HI)' : 'English (EN)' }}
            </button>
            <NuxtLink
              to="/services/find"
              class="px-3 py-1.5 bg-white border border-slate-300 rounded-xl text-xs font-semibold text-slate-700"
              >Find Local Jobs</NuxtLink
            >
          </div>
        </div>

        <div
          v-if="statusMsg"
          class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium"
        >
          {{ statusMsg }}
        </div>

        <form
          @submit.prevent="saveProfile"
          class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs space-y-4"
        >
          <h2 class="text-base font-bold text-slate-900">Availability &amp; Service Rate</h2>
          <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <select
              v-model="form.rate_type"
              class="px-3 py-2 border border-slate-300 rounded-xl bg-white text-sm"
            >
              <option value="hourly">Hourly</option>
              <option value="daily">Daily</option>
              <option value="monthly">Monthly</option>
            </select>
            <input
              v-model.number="form.rate_amount"
              type="number"
              min="0"
              placeholder="Rate (INR)"
              class="px-3 py-2 border border-slate-300 rounded-xl text-sm"
            />
            <input
              v-model="form.work_start_time"
              type="time"
              class="px-3 py-2 border border-slate-300 rounded-xl text-sm"
            />
            <input
              v-model="form.work_end_time"
              type="time"
              class="px-3 py-2 border border-slate-300 rounded-xl text-sm"
            />
          </div>
          <div class="grid grid-cols-1 md:grid-cols-4 gap-3 items-center">
            <select
              v-model="form.profile_visibility"
              class="px-3 py-2 border border-slate-300 rounded-xl bg-white text-sm"
            >
              <option value="public">Public (Phone shown during hours)</option>
              <option value="private">Private (Require Request to Contact)</option>
            </select>
            <input
              v-model="form.locality_text"
              type="text"
              placeholder="Locality / Area"
              class="px-3 py-2 border border-slate-300 rounded-xl text-sm"
            />
            <input
              v-model.number="form.service_radius_km"
              type="number"
              min="1"
              max="100"
              placeholder="Radius (km)"
              class="px-3 py-2 border border-slate-300 rounded-xl text-sm"
            />
            <label class="flex items-center gap-2 text-sm">
              <input
                v-model="form.is_available_now"
                type="checkbox"
                class="rounded border-slate-300 text-primary-600"
              />
              <span>{{ t('availableNow') }}</span>
            </label>
          </div>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <input
              v-model="form.bio_en"
              type="text"
              placeholder="Short Bio (English)"
              class="px-3 py-2 border border-slate-300 rounded-xl text-sm"
            />
            <input
              v-model="form.bio_hi"
              type="text"
              placeholder="संक्षिप्त परिचय (हिंदी)"
              class="px-3 py-2 border border-slate-300 rounded-xl text-sm"
            />
          </div>
          <button
            type="submit"
            class="px-5 py-2 bg-primary-600 text-white rounded-xl text-sm font-semibold cursor-pointer"
          >
            Save Service Profile
          </button>
        </form>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs space-y-3">
            <h2 class="text-base font-bold text-slate-900">
              Incoming Connect / Contact Requests ({{ requests.length }})
            </h2>
            <div
              v-for="req in requests"
              :key="req.id"
              class="p-3 rounded-xl border border-slate-200 flex justify-between items-center text-xs"
            >
              <div>
                <p class="font-bold">{{ req.request_kind.toUpperCase() }} — {{ req.reason }}</p>
                <p class="text-slate-600">{{ req.message || 'No message' }}</p>
              </div>
              <div class="flex gap-1.5">
                <button
                  v-if="req.status === 'pending'"
                  type="button"
                  @click="respondReq(req.id, 'accepted')"
                  class="px-2.5 py-1 bg-emerald-600 text-white rounded-lg cursor-pointer"
                >
                  Accept
                </button>
                <button
                  v-if="req.status === 'pending'"
                  type="button"
                  @click="respondReq(req.id, 'rejected')"
                  class="px-2.5 py-1 bg-slate-200 rounded-lg cursor-pointer"
                >
                  Reject
                </button>
                <span v-else class="font-semibold capitalize">{{ req.status }}</span>
              </div>
            </div>
          </div>

          <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs space-y-3">
            <h2 class="text-base font-bold text-slate-900">
              Active Picked Tasks &amp; Live GPS ({{ picks.length }})
            </h2>
            <div
              v-for="pk in picks"
              :key="pk.id"
              class="p-3 rounded-xl border border-slate-200 space-y-2 text-xs"
            >
              <div class="flex justify-between">
                <strong>{{ pk.job_posting?.title }}</strong>
                <span class="capitalize font-semibold text-primary-600">{{ pk.status }}</span>
              </div>
              <div v-if="pk.status !== 'completed'" class="flex flex-wrap gap-2">
                <button
                  type="button"
                  @click="pingPick(pk.id)"
                  class="px-2.5 py-1 bg-indigo-600 text-white rounded-lg cursor-pointer"
                >
                  Send Live GPS Ping
                </button>
                <button
                  type="button"
                  @click="updatePick(pk.id, 'completed')"
                  class="px-2.5 py-1 bg-emerald-600 text-white rounded-lg cursor-pointer"
                >
                  Mark Complete
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import { portalFetch } from '~/utils/api';
import { getLayoutContainerClass, getSectionFrameClass } from '~/utils/themeTokens';

definePageMeta({ layout: false, middleware: 'employee-auth' });

const { company, layoutStructure } = useThemeConfig();
const { token } = useEmployeeAuth();
const { locale, toggleLocale, t } = useHyperlocalLocale();

const requests = ref<Array<Record<string, any>>>([]);
const picks = ref<Array<Record<string, any>>>([]);
const statusMsg = ref<string | null>(null);

const form = reactive({
  rate_type: 'daily',
  rate_amount: 600,
  work_start_time: '09:00',
  work_end_time: '19:00',
  is_available_now: true,
  profile_visibility: 'public',
  locality_text: '',
  service_radius_km: 10,
  bio_en: '',
  bio_hi: '',
  qr_code_token: '',
});

const loadAll = async () => {
  const [pRes, rRes, pkRes] = await Promise.all([
    portalFetch<any>('/api/seeker/profile', { token: token.value }),
    portalFetch<any>('/api/seeker/requests', { token: token.value }),
    portalFetch<any>('/api/seeker/picks', { token: token.value }),
  ]);
  Object.assign(form, pRes?.data || {});
  requests.value = rRes?.data || [];
  picks.value = pkRes?.data || [];
};

const saveProfile = async () => {
  await portalFetch('/api/seeker/profile', {
    method: 'PUT',
    token: token.value,
    body: { ...form },
  });
  statusMsg.value = 'Service helper profile saved.';
  await loadAll();
};

const respondReq = async (id: number, status: 'accepted' | 'rejected') => {
  await portalFetch(`/api/seeker/requests/${id}/respond`, {
    method: 'PATCH',
    token: token.value,
    body: { status },
  });
  await loadAll();
};

const updatePick = async (id: number, status: string) => {
  await portalFetch(`/api/seeker/picks/${id}/status`, {
    method: 'PATCH',
    token: token.value,
    body: { status },
  });
  await loadAll();
};

const pingPick = async (id: number) => {
  if (!navigator?.geolocation) return;
  navigator.geolocation.getCurrentPosition(async (pos) => {
    await portalFetch(`/api/seeker/picks/${id}/ping`, {
      method: 'POST',
      token: token.value,
      body: { latitude: pos.coords.latitude, longitude: pos.coords.longitude },
    });
    statusMsg.value = 'Live GPS location updated.';
  });
};

onMounted(loadAll);
useHead({
  title: computed(() => `Seeker Services Console - ${company.value?.name || 'Job Portal'}`),
});
</script>
