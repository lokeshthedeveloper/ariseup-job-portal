<template>
  <NuxtLayout name="theme">
    <div class="py-10 bg-slate-50 min-h-[75vh]" :class="getSectionFrameClass(layoutStructure)">
      <div :class="[getLayoutContainerClass(layoutStructure), 'space-y-6']">
        <div
          class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs flex flex-wrap justify-between items-center gap-3"
        >
          <h1 class="text-2xl font-extrabold text-slate-900">{{ t('providerTitle') }}</h1>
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
              >Find Nearby Helpers</NuxtLink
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
          @submit.prevent="postLocalJob"
          class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs grid grid-cols-1 md:grid-cols-3 gap-3"
        >
          <input
            v-model="jobForm.title"
            type="text"
            required
            placeholder="Task Title (English, e.g. Plumber needed)"
            class="px-3 py-2 border border-slate-300 rounded-xl text-sm"
          />
          <input
            v-model="jobForm.title_hi"
            type="text"
            placeholder="काम का नाम (हिंदी, जैसे प्लंबर चाहिए)"
            class="px-3 py-2 border border-slate-300 rounded-xl text-sm"
          />
          <input
            v-model="jobForm.location_text"
            type="text"
            required
            placeholder="Locality / Address"
            class="px-3 py-2 border border-slate-300 rounded-xl text-sm"
          />
          <input
            v-model.number="jobForm.salary_min"
            type="number"
            min="0"
            placeholder="Offer Rate (INR)"
            class="px-3 py-2 border border-slate-300 rounded-xl text-sm"
          />
          <input
            v-model="jobForm.description"
            type="text"
            required
            placeholder="Task details"
            class="px-3 py-2 border border-slate-300 rounded-xl text-sm"
          />
          <button
            type="submit"
            class="px-4 py-2 bg-primary-600 text-white rounded-xl text-sm font-semibold cursor-pointer"
          >
            Post Instant Local Task
          </button>
        </form>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs space-y-3">
            <h2 class="text-base font-bold text-slate-900">
              Sent Connect / Contact Requests ({{ requests.length }})
            </h2>
            <div
              v-for="r in requests"
              :key="r.id"
              class="p-3 rounded-xl border border-slate-200 text-xs flex justify-between items-center"
            >
              <div>
                <strong>{{ r.helper_name }}</strong>
                <p class="text-slate-600">{{ r.request_kind }} ({{ r.status }})</p>
                <p v-if="r.helper_phone" class="text-emerald-700 font-bold">
                  Phone: {{ r.helper_phone }}
                </p>
              </div>
              <span class="px-2 py-0.5 rounded-full bg-slate-100 font-semibold capitalize">{{
                r.status
              }}</span>
            </div>
          </div>

          <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs space-y-3">
            <h2 class="text-base font-bold text-slate-900">
              Picked Tasks &amp; Live Tracking ({{ activePicks.length }})
            </h2>
            <div
              v-for="pk in activePicks"
              :key="pk.id"
              class="p-3 rounded-xl border border-slate-200 text-xs space-y-1"
            >
              <div class="flex justify-between font-bold">
                <span>{{ pk.job_posting?.title }}</span>
                <span class="capitalize">{{ pk.status }}</span>
              </div>
              <p>Assigned: {{ pk.seeker?.fullname }}</p>
              <p v-if="pk.tracking_session?.last_latitude" class="text-indigo-700 font-mono">
                GPS: {{ pk.tracking_session.last_latitude }},
                {{ pk.tracking_session.last_longitude }}
              </p>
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

definePageMeta({ layout: false, middleware: 'employer-auth' });

const { company, layoutStructure } = useThemeConfig();
const { token } = useEmployerAuth();
const { locale, toggleLocale, t } = useHyperlocalLocale();

const requests = ref<Array<Record<string, any>>>([]);
const activePicks = ref<Array<Record<string, any>>>([]);
const statusMsg = ref<string | null>(null);

const jobForm = reactive({
  title: '',
  title_hi: '',
  location_text: '',
  salary_min: 500,
  description: '',
});

const loadAll = async () => {
  const res = await portalFetch<any>('/api/provider/dashboard', { token: token.value });
  requests.value = res?.data?.requests || [];
  activePicks.value = res?.data?.active_picks || [];
};

const postLocalJob = async () => {
  await portalFetch('/api/provider/jobs', {
    method: 'POST',
    token: token.value,
    body: { ...jobForm },
  });
  statusMsg.value = 'Local task published.';
  jobForm.title = '';
  jobForm.title_hi = '';
  jobForm.location_text = '';
  jobForm.description = '';
  await loadAll();
};

onMounted(loadAll);
useHead({
  title: computed(() => `Provider Services Console - ${company.value?.name || 'Job Portal'}`),
});
</script>
