<template>
  <NuxtLayout name="theme">
    <div class="py-10 bg-slate-50 min-h-[75vh]" :class="getSectionFrameClass(layoutStructure)">
      <div :class="[getLayoutContainerClass(layoutStructure), 'space-y-6']">
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs space-y-4">
          <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
              <h1 class="text-2xl font-extrabold text-slate-900">{{ t('findHelpersBtn') }}</h1>
              <p class="text-xs text-slate-600">{{ t('hubSubtitle') }}</p>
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
                to="/services"
                class="px-3 py-1.5 bg-white border border-slate-300 rounded-xl text-xs font-semibold text-slate-700"
              >
                ← Services Hub
              </NuxtLink>
            </div>
          </div>

          <form
            @submit.prevent="searchAll"
            class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center"
          >
            <select
              v-model="filters.category_id"
              class="md:col-span-3 px-3 py-2 border border-slate-300 rounded-xl bg-white text-sm"
            >
              <option value="">{{ t('allCategories') }}</option>
              <option v-for="cat in flatCategories" :key="cat.id" :value="String(cat.id)">
                {{ locale === 'hi' ? cat.name_hi : cat.name_en }}
              </option>
            </select>
            <input
              v-model.number="filters.radius_km"
              type="number"
              min="1"
              max="100"
              :placeholder="t('radiusLabel')"
              class="md:col-span-2 px-3 py-2 border border-slate-300 rounded-xl text-sm"
            />
            <label
              class="md:col-span-3 flex items-center gap-2 text-sm text-slate-700 cursor-pointer"
            >
              <input
                v-model="filters.available_now"
                type="checkbox"
                class="rounded border-slate-300 text-primary-600"
              />
              <span>{{ t('availableNow') }}</span>
            </label>
            <button
              type="button"
              @click="captureGps"
              class="md:col-span-2 px-3 py-2 bg-slate-100 hover:bg-slate-200 rounded-xl text-xs font-semibold text-slate-800 cursor-pointer"
            >
              {{ t('useGps') }}
            </button>
            <button
              type="submit"
              class="md:col-span-2 px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-xl text-sm cursor-pointer"
            >
              {{ t('searchBtn') }}
            </button>
          </form>
        </div>

        <div
          v-if="statusMsg"
          class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium"
        >
          {{ statusMsg }}
        </div>
        <div
          v-if="errorMsg"
          class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm font-medium"
        >
          {{ errorMsg }}
        </div>

        <!-- Helpers Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
          <div
            v-for="helper in helpers"
            :key="helper.id"
            class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3"
          >
            <div class="flex justify-between items-start gap-2">
              <div>
                <h2 class="font-bold text-slate-900">{{ helper.display_name }}</h2>
                <p class="text-xs text-primary-600 font-semibold">
                  {{
                    locale === 'hi'
                      ? helper.category?.name_hi || 'सामान्य सहायक'
                      : helper.category?.name_en || 'General Helper'
                  }}
                </p>
              </div>
              <span
                class="px-2 py-0.5 rounded-full text-[11px] font-bold"
                :class="
                  helper.live_available
                    ? 'bg-emerald-50 text-emerald-700'
                    : 'bg-slate-100 text-slate-600'
                "
              >
                {{ helper.live_available ? 'Available' : 'Off-Shift' }}
              </span>
            </div>

            <div class="text-xs text-slate-600 space-y-1">
              <p>
                Rate:
                <strong
                  >{{ helper.currency }} {{ helper.rate_amount }} / {{ helper.rate_type }}</strong
                >
              </p>
              <p>
                Hours: {{ helper.work_start_time }} – {{ helper.work_end_time }}
                <span v-if="helper.distance_km !== null">· {{ helper.distance_km }} km away</span>
              </p>
              <p v-if="helper.locality_text">{{ helper.locality_text }}</p>
            </div>

            <p
              v-if="locale === 'hi' ? helper.bio_hi : helper.bio_en"
              class="text-xs text-slate-700"
            >
              {{ locale === 'hi' ? helper.bio_hi : helper.bio_en }}
            </p>

            <div class="pt-2 border-t border-slate-100">
              <p v-if="helper.phone" class="text-xs font-bold text-emerald-700">
                Phone: {{ helper.phone }}
              </p>
              <div v-else class="flex flex-wrap items-center justify-between gap-2">
                <span class="text-[11px] text-slate-500">{{ t('contactLocked') }}</span>
                <button
                  type="button"
                  @click="sendRequest(helper)"
                  :disabled="helper.request_pending"
                  class="px-3 py-1.5 bg-primary-600 text-white rounded-xl text-xs font-semibold cursor-pointer disabled:opacity-50"
                >
                  {{
                    helper.request_pending
                      ? t('requestPending')
                      : helper.lock_reason
                        ? t('requestContact')
                        : t('requestConnect')
                  }}
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Local Jobs Pick List -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
          <h2 class="text-lg font-bold text-slate-900">{{ t('openLocalJobs') }}</h2>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div
              v-for="job in localJobs"
              :key="job.id"
              class="p-4 rounded-xl border border-slate-200 flex items-center justify-between gap-3"
            >
              <div>
                <h3 class="font-bold text-slate-900 text-sm">
                  {{ locale === 'hi' && job.title_hi ? job.title_hi : job.title }}
                </h3>
                <p class="text-xs text-slate-600">
                  {{ job.location_text }} · INR {{ job.salary_min || 0 }} / {{ job.salary_type }}
                </p>
              </div>
              <button
                type="button"
                @click="pickLocalJob(job.id)"
                class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl cursor-pointer"
              >
                {{ t('pickJob') }}
              </button>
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

definePageMeta({ layout: false });

const route = useRoute();
const { company, layoutStructure } = useThemeConfig();
const { locale, toggleLocale, t } = useHyperlocalLocale();
const { token: employeeToken } = useEmployeeAuth();
const { token: employerToken } = useEmployerAuth();

const helpers = ref<Array<Record<string, any>>>([]);
const localJobs = ref<Array<Record<string, any>>>([]);
const flatCategories = ref<Array<Record<string, any>>>([]);
const statusMsg = ref<string | null>(null);
const errorMsg = ref<string | null>(null);

const filters = reactive({
  category_id: String(route.query.category_id || ''),
  radius_km: 15,
  available_now: false,
  lat: null as number | null,
  lng: null as number | null,
});

const captureGps = () => {
  if (!navigator?.geolocation) return;
  navigator.geolocation.getCurrentPosition((pos) => {
    filters.lat = Number(pos.coords.latitude.toFixed(6));
    filters.lng = Number(pos.coords.longitude.toFixed(6));
    searchAll();
  });
};

const searchAll = async () => {
  errorMsg.value = null;
  try {
    const activeToken = employerToken.value || employeeToken.value;
    const [hRes, jRes] = await Promise.all([
      portalFetch<any>('/api/portal/services/helpers', {
        token: activeToken,
        query: {
          ...(filters.category_id ? { category_id: filters.category_id } : {}),
          ...(filters.lat !== null && filters.lng !== null
            ? { lat: filters.lat, lng: filters.lng, radius_km: filters.radius_km }
            : {}),
          ...(filters.available_now ? { available_now: 1 } : {}),
        },
      }),
      portalFetch<any>('/api/portal/services/jobs'),
    ]);
    helpers.value = hRes?.data || [];
    localJobs.value = jRes?.data?.data || [];
  } catch (err: any) {
    errorMsg.value = err?.data?.message || 'Unable to load hyperlocal discovery.';
  }
};

const sendRequest = async (helper: Record<string, any>) => {
  statusMsg.value = null;
  errorMsg.value = null;
  if (!employerToken.value) {
    errorMsg.value = 'Please sign in as a Household / Provider (Employer) to request contact.';
    return;
  }
  try {
    const res = await portalFetch<any>('/api/provider/requests', {
      method: 'POST',
      token: employerToken.value,
      body: {
        seeker_service_profile_id: helper.id,
        request_kind: helper.lock_reason ? 'contact' : 'connect',
        message: 'Looking for service support nearby.',
      },
    });
    statusMsg.value = res?.message || 'Request sent.';
    await searchAll();
  } catch (err: any) {
    errorMsg.value = err?.data?.message || 'Failed to send request.';
  }
};

const pickLocalJob = async (jobId: number) => {
  statusMsg.value = null;
  errorMsg.value = null;
  if (!employeeToken.value) {
    errorMsg.value = 'Please sign in as a Service Helper / Candidate to pick a task.';
    return;
  }
  try {
    const res = await portalFetch<any>(`/api/seeker/jobs/${jobId}/pick`, {
      method: 'POST',
      token: employeeToken.value,
    });
    statusMsg.value = res?.message || 'Task accepted!';
  } catch (err: any) {
    errorMsg.value = err?.data?.message || 'Unable to pick job.';
  }
};

onMounted(async () => {
  try {
    const ov = await portalFetch<any>('/api/portal/services/overview');
    const list: Array<Record<string, any>> = [];
    for (const parent of ov?.data?.categories || []) {
      list.push(parent);
      for (const child of parent.children || []) {
        list.push(child);
      }
    }
    flatCategories.value = list;
  } catch {
    // Non-hyperlocal fallback
  }
  await searchAll();
});

useHead({ title: computed(() => `Find Local Helpers - ${company.value?.name || 'Job Portal'}`) });
</script>
