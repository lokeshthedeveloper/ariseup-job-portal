<template>
  <NuxtLayout name="theme">
    <PortalWorkspaceShell
      kicker="Service Worker Console"
      :title="t('seekerTitle')"
      :subtitle="`QR Token: ${form.qr_code_token || 'Generating...'}`"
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
          <NuxtLink
            to="/services/find"
            class="px-3.5 py-2 text-xs"
            :class="uiProfile.primaryBtnClass"
          >
            Find Local Jobs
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
        <ThemeAlertBanner variant="success" :message="statusMsg" />

        <form class="p-6 space-y-4" :class="cardClass" @submit.prevent="saveProfile">
          <h2 class="text-base" :class="profile.headingClass">Availability &amp; Service Rate</h2>
          <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <select v-model="form.rate_type" class="px-3 py-2 text-sm" :class="selectClass">
              <option value="hourly">Hourly</option>
              <option value="daily">Daily</option>
              <option value="monthly">Monthly</option>
            </select>
            <input
              v-model.number="form.rate_amount"
              type="number"
              min="0"
              placeholder="Rate (INR)"
              class="px-3 py-2 text-sm"
              :class="inputClass"
            />
            <input
              v-model="form.work_start_time"
              type="time"
              class="px-3 py-2 text-sm"
              :class="inputClass"
            />
            <input
              v-model="form.work_end_time"
              type="time"
              class="px-3 py-2 text-sm"
              :class="inputClass"
            />
          </div>
          <div class="grid grid-cols-1 md:grid-cols-4 gap-3 items-center">
            <select
              v-model="form.profile_visibility"
              class="px-3 py-2 text-sm"
              :class="selectClass"
            >
              <option value="public">Public (Phone shown during hours)</option>
              <option value="private">Private (Require Request to Contact)</option>
            </select>
            <input
              v-model="form.locality_text"
              type="text"
              placeholder="Locality / Area"
              class="px-3 py-2 text-sm"
              :class="inputClass"
            />
            <input
              v-model.number="form.service_radius_km"
              type="number"
              min="1"
              max="100"
              placeholder="Radius (km)"
              class="px-3 py-2 text-sm"
              :class="inputClass"
            />
            <label
              class="flex items-center gap-2 text-sm cursor-pointer"
              :class="profile.bodyTextClass"
            >
              <input
                v-model="form.is_available_now"
                type="checkbox"
                :class="profile.checkboxClass"
              />
              <span>{{ t('availableNow') }}</span>
            </label>
          </div>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <input
              v-model="form.bio_en"
              type="text"
              placeholder="Short Bio (English)"
              class="px-3 py-2 text-sm"
              :class="inputClass"
            />
            <input
              v-model="form.bio_hi"
              type="text"
              placeholder="संक्षिप्त परिचय (हिंदी)"
              class="px-3 py-2 text-sm"
              :class="inputClass"
            />
          </div>
          <button type="submit" class="px-5 py-2 text-sm cursor-pointer" :class="primaryBtnClass">
            Save Service Profile
          </button>
        </form>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <div class="p-6 space-y-3" :class="cardClass">
            <h2 class="text-base" :class="profile.headingClass">
              Incoming Connect / Contact Requests ({{ requests.length }})
            </h2>
            <p v-if="requests.length === 0" class="text-sm" :class="profile.mutedTextClass">
              No incoming requests yet.
            </p>
            <div
              v-for="req in requests"
              :key="req.id"
              class="p-3 flex justify-between items-center gap-2 text-xs"
              :class="subPanelClass"
            >
              <div>
                <p class="font-bold" :class="profile.headingClass">
                  {{ req.request_kind.toUpperCase() }} — {{ req.reason }}
                </p>
                <p :class="profile.mutedTextClass">{{ req.message || 'No message' }}</p>
              </div>
              <div class="flex gap-1.5">
                <button
                  v-if="req.status === 'pending'"
                  type="button"
                  class="px-2.5 py-1 cursor-pointer"
                  :class="primaryBtnClass"
                  @click="respondReq(req.id, 'accepted')"
                >
                  Accept
                </button>
                <button
                  v-if="req.status === 'pending'"
                  type="button"
                  class="px-2.5 py-1 cursor-pointer"
                  :class="outlineBtnClass"
                  @click="respondReq(req.id, 'rejected')"
                >
                  Reject
                </button>
                <ThemeStatusBadge v-else :label="String(req.status)" tone="info" />
              </div>
            </div>
          </div>

          <div class="p-6 space-y-3" :class="cardClass">
            <h2 class="text-base" :class="profile.headingClass">
              Active Picked Tasks &amp; Live GPS ({{ picks.length }})
            </h2>
            <p v-if="picks.length === 0" class="text-sm" :class="profile.mutedTextClass">
              No picked local tasks yet.
            </p>
            <div
              v-for="pk in picks"
              :key="pk.id"
              class="p-3 space-y-2 text-xs"
              :class="subPanelClass"
            >
              <div class="flex justify-between items-center gap-2">
                <strong :class="profile.headingClass">{{ pk.job_posting?.title }}</strong>
                <ThemeStatusBadge :label="String(pk.status)" tone="primary" />
              </div>
              <div v-if="pk.status !== 'completed'" class="flex flex-wrap gap-2">
                <button
                  type="button"
                  class="px-2.5 py-1 cursor-pointer"
                  :class="outlineBtnClass"
                  @click="pingPick(pk.id)"
                >
                  Send Live GPS Ping
                </button>
                <button
                  type="button"
                  class="px-2.5 py-1 cursor-pointer"
                  :class="primaryBtnClass"
                  @click="updatePick(pk.id, 'completed')"
                >
                  Mark Complete
                </button>
              </div>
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
import ThemeStatusBadge from '~/components/ui/ThemeStatusBadge.vue';
import { portalFetch } from '~/utils/api';
import { getThemeProfile, normalizeThemeSlug } from '~/utils/themeTokens';

definePageMeta({ layout: false, middleware: 'employee-auth' });

const { company, themeSlug } = useThemeConfig();
const uiProfile = computed(() => getThemeProfile(normalizeThemeSlug(themeSlug.value)));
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
