<template>
  <NuxtLayout name="theme">
    <PortalWorkspaceShell
      kicker="Hyperlocal Discovery"
      :title="t('findHelpersBtn')"
      :subtitle="t('hubSubtitle')"
    >
      <template #header-actions>
        <div class="flex flex-wrap gap-2">
          <button
            type="button"
            class="px-3.5 py-2 text-xs cursor-pointer"
            :class="uiProfile.outlineBtnClass"
            @click="toggleLocale"
          >
            {{ locale === 'en' ? 'हिंदी (HI)' : 'English (EN)' }}
          </button>
          <NuxtLink to="/services" class="px-3.5 py-2 text-xs" :class="uiProfile.outlineBtnClass">
            ← Services Hub
          </NuxtLink>
        </div>
      </template>

      <template
        #default="{
          profile,
          cardClass,
          inputClass,
          selectClass,
          primaryBtnClass,
          outlineBtnClass,
          subPanelClass,
        }"
      >
        <form class="p-5 sm:p-6" :class="cardClass" @submit.prevent="searchAll">
          <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
            <select
              v-model="filters.category_id"
              class="md:col-span-3 px-3 py-2 text-sm"
              :class="selectClass"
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
              class="md:col-span-2 px-3 py-2 text-sm"
              :class="inputClass"
            />
            <label
              class="md:col-span-3 flex items-center gap-2 text-sm cursor-pointer"
              :class="profile.bodyTextClass"
            >
              <input
                v-model="filters.available_now"
                type="checkbox"
                :class="profile.checkboxClass"
              />
              <span>{{ t('availableNow') }}</span>
            </label>
            <button
              type="button"
              class="md:col-span-2 px-3 py-2 text-xs cursor-pointer"
              :class="outlineBtnClass"
              @click="captureGps"
            >
              {{ t('useGps') }}
            </button>
            <button
              type="submit"
              class="md:col-span-2 px-4 py-2 text-sm cursor-pointer"
              :class="primaryBtnClass"
            >
              {{ t('searchBtn') }}
            </button>
          </div>
        </form>

        <ThemeAlertBanner variant="success" :message="statusMsg" />
        <ThemeAlertBanner variant="error" :message="errorMsg" />

        <!-- Helpers Grid -->
        <ThemeEmptyState
          v-if="helpers.length === 0"
          title="No local helpers matched"
          description="Try increasing your service radius or clearing category filters."
        />
        <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
          <div
            v-for="helper in helpers"
            :key="helper.id"
            class="p-5 space-y-3"
            :class="[cardClass, profile.motionClass]"
          >
            <div class="flex justify-between items-start gap-2">
              <div>
                <h2 class="font-bold text-base" :class="profile.headingClass">
                  {{ helper.display_name }}
                </h2>
                <p class="text-xs font-semibold mt-0.5" :class="profile.mutedTextClass">
                  {{
                    locale === 'hi'
                      ? helper.category?.name_hi || 'सामान्य सहायक'
                      : helper.category?.name_en || 'General Helper'
                  }}
                </p>
              </div>
              <ThemeStatusBadge
                :label="helper.live_available ? 'Available' : 'Off-Shift'"
                :tone="helper.live_available ? 'success' : 'neutral'"
                dot
              />
            </div>

            <div class="text-xs space-y-1" :class="profile.mutedTextClass">
              <p>
                Rate:
                <strong :class="profile.headingClass">
                  {{ helper.currency }} {{ helper.rate_amount }} / {{ helper.rate_type }}
                </strong>
              </p>
              <p>
                Hours: {{ helper.work_start_time }} – {{ helper.work_end_time }}
                <span v-if="helper.distance_km !== null">· {{ helper.distance_km }} km away</span>
              </p>
              <p v-if="helper.locality_text">{{ helper.locality_text }}</p>
            </div>

            <p
              v-if="locale === 'hi' ? helper.bio_hi : helper.bio_en"
              class="text-xs leading-relaxed"
              :class="profile.bodyTextClass"
            >
              {{ locale === 'hi' ? helper.bio_hi : helper.bio_en }}
            </p>

            <div class="pt-2 border-t" :class="profile.dividerClass">
              <p
                v-if="helper.phone"
                class="text-xs font-bold text-emerald-600 dark:text-emerald-400"
              >
                Phone: {{ helper.phone }}
              </p>
              <div v-else class="flex flex-wrap items-center justify-between gap-2">
                <span class="text-[11px]" :class="profile.mutedTextClass">{{
                  t('contactLocked')
                }}</span>
                <button
                  type="button"
                  :disabled="helper.request_pending"
                  class="px-3 py-1.5 text-xs cursor-pointer disabled:opacity-50"
                  :class="primaryBtnClass"
                  @click="sendRequest(helper)"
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
        <div class="p-6 space-y-4" :class="cardClass">
          <h2 class="text-lg" :class="profile.headingClass">{{ t('openLocalJobs') }}</h2>
          <p v-if="localJobs.length === 0" class="text-sm" :class="profile.mutedTextClass">
            No open local tasks right now.
          </p>
          <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div
              v-for="job in localJobs"
              :key="job.id"
              class="p-4 flex items-center justify-between gap-3"
              :class="subPanelClass"
            >
              <div>
                <h3 class="text-sm font-bold" :class="profile.headingClass">
                  {{ locale === 'hi' && job.title_hi ? job.title_hi : job.title }}
                </h3>
                <p class="text-xs mt-0.5" :class="profile.mutedTextClass">
                  {{ job.location_text }} · INR {{ job.salary_min || 0 }} / {{ job.salary_type }}
                </p>
              </div>
              <button
                type="button"
                class="px-3 py-1.5 text-xs cursor-pointer shrink-0"
                :class="primaryBtnClass"
                @click="pickLocalJob(job.id)"
              >
                {{ t('pickJob') }}
              </button>
            </div>
          </div>
        </div>
      </template>
    </PortalWorkspaceShell>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import PortalWorkspaceShell from '~/components/website/PortalWorkspaceShell.vue';
import ThemeAlertBanner from '~/components/ui/ThemeAlertBanner.vue';
import ThemeEmptyState from '~/components/website/shared/ThemeEmptyState.vue';
import ThemeStatusBadge from '~/components/ui/ThemeStatusBadge.vue';
import { portalFetch } from '~/utils/api';
import { getThemeProfile, normalizeThemeSlug } from '~/utils/themeTokens';

definePageMeta({ layout: false });

const route = useRoute();
const { company, themeSlug } = useThemeConfig();
const uiProfile = computed(() => getThemeProfile(normalizeThemeSlug(themeSlug.value)));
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
