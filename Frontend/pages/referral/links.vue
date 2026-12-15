<template>
  <NuxtLayout name="theme">
    <PortalWorkspaceShell
      persona="referral"
      kicker="Affiliate Campaigns & Tracking"
      title="Refer Candidates & Affiliate Links"
      subtitle="Share your unique job referral links or submit a direct candidate referral."
    >
      <template
        #default="{ profile, cardClass, inputClass, selectClass, primaryBtnClass, subPanelClass }"
      >
        <ThemeAlertBanner variant="success" :message="statusMsg" />
        <ThemeAlertBanner variant="error" :message="errorMsg" />

        <div v-if="campaigns.length" class="p-6 space-y-4" :class="cardClass">
          <h2 class="text-base" :class="profile.headingClass">
            Funded Referral Campaigns ({{ campaigns.length }})
          </h2>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div
              v-for="camp in campaigns"
              :key="camp.id"
              class="p-4 flex items-center justify-between gap-3"
              :class="subPanelClass"
            >
              <div>
                <h3 class="text-sm font-bold" :class="profile.headingClass">{{ camp.title }}</h3>
                <p class="text-xs mt-0.5" :class="profile.mutedTextClass">
                  {{ camp.job?.title }} • Reward: {{ camp.currency }} {{ camp.reward_amount }}
                </p>
                <p class="text-xs mt-1" :class="profile.mutedTextClass">
                  Window: {{ camp.attribution_window_days }}d • Remaining Pool: {{ camp.currency }}
                  {{ camp.remaining_balance }}
                </p>
              </div>
              <button
                v-if="!camp.accepted"
                type="button"
                class="px-3.5 py-2 text-xs cursor-pointer shrink-0"
                :class="primaryBtnClass"
                @click="acceptCampaign(camp.id)"
              >
                Accept Job
              </button>
              <ThemeStatusBadge v-else label="Accepted" tone="success" />
            </div>
          </div>
        </div>

        <form class="p-6 space-y-4" :class="cardClass" @submit.prevent="submitReferral">
          <h2 class="text-base" :class="profile.headingClass">Submit Direct Candidate Referral</h2>
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <select
              v-model="refForm.job_posting_id"
              required
              class="px-3 py-2 text-sm"
              :class="selectClass"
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
              class="px-3 py-2 text-sm"
              :class="inputClass"
            />
            <input
              v-model="refForm.candidate_email"
              type="email"
              required
              placeholder="Candidate Email"
              class="px-3 py-2 text-sm"
              :class="inputClass"
            />
            <input
              v-model="refForm.candidate_phone"
              type="tel"
              required
              placeholder="Candidate Phone"
              class="px-3 py-2 text-sm"
              :class="inputClass"
            />
          </div>
          <button type="submit" class="px-5 py-2.5 text-sm cursor-pointer" :class="primaryBtnClass">
            Refer Candidate &amp; Generate Tracking Link
          </button>
        </form>

        <ThemeDataTable
          :title="`Your Referred Candidates (${referrals.length})`"
          :is-empty="referrals.length === 0"
          empty-title="No referred candidates yet"
          empty-description="Submit a candidate referral above or accept a funded campaign to generate tracking links."
        >
          <template #head>
            <th class="py-3 pr-4">Candidate</th>
            <th class="py-3 pr-4">Job</th>
            <th class="py-3 pr-4">Journey Stage</th>
            <th class="py-3">Tracking Token Link</th>
          </template>
          <tr v-for="r in referrals" :key="r.id" :class="profile.tableRowClass">
            <td class="py-3 pr-4">
              <div class="font-semibold" :class="profile.headingClass">{{ r.candidate_name }}</div>
              <div class="text-xs" :class="profile.mutedTextClass">{{ r.candidate_email }}</div>
            </td>
            <td class="py-3 pr-4" :class="profile.bodyTextClass">{{ r.job_posting?.title }}</td>
            <td class="py-3 pr-4">
              <ThemeStatusBadge
                :label="String(r.journey_stage || 'submitted').replace(/_/g, ' ')"
                tone="primary"
              />
            </td>
            <td class="py-3 text-xs">
              <span class="px-2 py-1" :class="profile.codeChipClass">
                /jobs/{{ r.job_posting?.slug }}?ref={{ r.referral_link_token }}
              </span>
            </td>
          </tr>
        </ThemeDataTable>
      </template>
    </PortalWorkspaceShell>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import PortalWorkspaceShell from '~/components/website/PortalWorkspaceShell.vue';
import ThemeAlertBanner from '~/components/ui/ThemeAlertBanner.vue';
import ThemeDataTable from '~/components/ui/ThemeDataTable.vue';
import ThemeStatusBadge from '~/components/ui/ThemeStatusBadge.vue';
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
