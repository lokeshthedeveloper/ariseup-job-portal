<template>
  <NuxtLayout name="theme">
    <PortalWorkspaceShell>
      <div class="space-y-6">
        <div
          class="flex flex-wrap items-center justify-between gap-4 bg-white p-6 rounded-2xl border border-slate-200 shadow-xs"
        >
          <div>
            <h1 class="text-2xl font-extrabold text-slate-900">
              Refer Candidates & Affiliate Links
            </h1>
            <p class="text-sm text-slate-600">
              Share your unique job referral links or submit a direct candidate referral.
            </p>
          </div>
          <NuxtLink
            to="/referral/dashboard"
            class="px-4 py-2 bg-white border border-slate-300 rounded-xl text-sm font-semibold text-slate-700"
            >← Dashboard</NuxtLink
          >
        </div>

        <div
          v-if="statusMsg"
          class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm"
        >
          {{ statusMsg }}
        </div>
        <div
          v-if="errorMsg"
          class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm"
        >
          {{ errorMsg }}
        </div>

        <div
          v-if="campaigns.length"
          class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4"
        >
          <h2 class="text-base font-bold text-slate-900">
            Funded Referral Campaigns ({{ campaigns.length }})
          </h2>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div
              v-for="camp in campaigns"
              :key="camp.id"
              class="p-4 rounded-xl border border-slate-200 flex items-center justify-between gap-3"
            >
              <div>
                <h3 class="font-bold text-slate-900">{{ camp.title }}</h3>
                <p class="text-xs text-slate-600">
                  {{ camp.job?.title }} • Reward: {{ camp.currency }} {{ camp.reward_amount }}
                </p>
                <p class="text-xs text-slate-500 mt-1">
                  Window: {{ camp.attribution_window_days }}d • Remaining Pool: {{ camp.currency }}
                  {{ camp.remaining_balance }}
                </p>
              </div>
              <button
                v-if="!camp.accepted"
                type="button"
                @click="acceptCampaign(camp.id)"
                class="px-3.5 py-2 bg-primary-600 text-white rounded-xl text-xs font-semibold cursor-pointer shrink-0"
              >
                Accept Job
              </button>
              <span
                v-else
                class="px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-700 text-xs font-semibold shrink-0"
                >Accepted</span
              >
            </div>
          </div>
        </div>

        <form
          @submit.prevent="submitReferral"
          class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4"
        >
          <h2 class="text-base font-bold text-slate-900">Submit Direct Candidate Referral</h2>
          <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <select
              v-model="refForm.job_posting_id"
              required
              class="px-3 py-2 border border-slate-300 rounded-xl bg-white text-sm"
            >
              <option :value="null">Select Open Job...</option>
              <option v-for="j in jobs" :key="j.id" :value="j.id">
                {{ j.title }} ({{ j.commission_label }})
              </option>
            </select>
            <input
              v-model="refForm.candidate_name"
              type="text"
              required
              placeholder="Candidate Full Name"
              class="px-3 py-2 border border-slate-300 rounded-xl text-sm"
            />
            <input
              v-model="refForm.candidate_email"
              type="email"
              required
              placeholder="Candidate Email"
              class="px-3 py-2 border border-slate-300 rounded-xl text-sm"
            />
            <input
              v-model="refForm.candidate_phone"
              type="tel"
              required
              placeholder="Candidate Phone"
              class="px-3 py-2 border border-slate-300 rounded-xl text-sm"
            />
          </div>
          <button
            type="submit"
            class="px-5 py-2.5 bg-primary-600 text-white font-semibold rounded-xl text-sm cursor-pointer"
          >
            Refer Candidate & Generate Tracking Link
          </button>
        </form>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
          <h2 class="text-base font-bold text-slate-900">
            Your Referred Candidates ({{ referrals.length }})
          </h2>
          <div class="overflow-x-auto">
            <table class="min-w-full text-sm text-left border-collapse">
              <thead>
                <tr class="border-b border-slate-200 text-xs uppercase text-slate-500">
                  <th class="py-3 pr-4">Candidate</th>
                  <th class="py-3 pr-4">Job</th>
                  <th class="py-3 pr-4">Journey Stage</th>
                  <th class="py-3">Tracking Token Link</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="r in referrals" :key="r.id" class="border-b border-slate-100">
                  <td class="py-3 pr-4">
                    <div class="font-semibold text-slate-900">{{ r.candidate_name }}</div>
                    <div class="text-xs text-slate-500">{{ r.candidate_email }}</div>
                  </td>
                  <td class="py-3 pr-4">{{ r.job_posting?.title }}</td>
                  <td class="py-3 pr-4">
                    <span
                      class="px-2.5 py-0.5 rounded-full text-xs font-semibold capitalize bg-primary-50 text-primary-700"
                    >
                      {{ r.journey_stage.replace(/_/g, ' ') }}
                    </span>
                  </td>
                  <td class="py-3 text-xs font-mono text-slate-600">
                    /jobs/{{ r.job_posting?.slug }}?ref={{ r.referral_link_token }}
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </PortalWorkspaceShell>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import PortalWorkspaceShell from '~/components/website/PortalWorkspaceShell.vue';
import { portalFetch } from '~/utils/api';

const { company } = useThemeConfig();
const { token } = useReferralAuth();

definePageMeta({
  layout: false,
  middleware: 'referral-auth',
});

const jobs = ref<Array<Record<string, any>>>([]);
const referrals = ref<Array<Record<string, any>>>([]);
const campaigns = ref<Array<Record<string, any>>>([]);
const statusMsg = ref<string | null>(null);
const errorMsg = ref<string | null>(null);

const refForm = reactive({
  job_posting_id: null as number | null,
  candidate_name: '',
  candidate_email: '',
  candidate_phone: '',
});

const loadLinks = async () => {
  const [res, campRes] = await Promise.all([
    portalFetch<any>('/api/referral/links', { token: token.value }),
    portalFetch<any>('/api/referral/campaigns', { token: token.value }),
  ]);
  jobs.value = res?.data?.jobs || [];
  referrals.value = res?.data?.referrals || [];
  campaigns.value = campRes?.data || [];
};

const acceptCampaign = async (campaignId: number) => {
  statusMsg.value = null;
  errorMsg.value = null;
  try {
    const res = await portalFetch<any>(`/api/referral/campaigns/${campaignId}/accept`, {
      method: 'POST',
      token: token.value,
    });
    statusMsg.value = res?.message || 'Campaign accepted.';
    await loadLinks();
  } catch (err: any) {
    errorMsg.value = err?.data?.message || 'Unable to accept campaign.';
  }
};

const submitReferral = async () => {
  statusMsg.value = null;
  errorMsg.value = null;
  try {
    const res = await portalFetch<any>('/api/referral/links', {
      method: 'POST',
      token: token.value,
      body: { ...refForm },
    });
    statusMsg.value = res?.message || 'Candidate referred cleanly.';
    refForm.candidate_name = '';
    refForm.candidate_email = '';
    refForm.candidate_phone = '';
    await loadLinks();
  } catch (err: any) {
    errorMsg.value =
      err?.data?.errors?.candidate_email?.[0] || err?.data?.message || 'Unable to submit referral.';
  }
};

onMounted(loadLinks);

useHead({
  title: computed(() => `Referral Links - ${company.value?.name || 'Job Portal'}`),
});
</script>
