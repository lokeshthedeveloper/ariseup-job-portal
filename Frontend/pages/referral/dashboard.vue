<template>
  <NuxtLayout name="theme">
    <PortalWorkspaceShell
      persona="referral"
      kicker="Affiliate & Agency Partner"
      title="Referral Partner Dashboard"
      :subtitle="`Partner Code: ${partner?.referral_code || '—'}`"
    >
      <template #header-actions>
        <div class="flex flex-wrap items-center gap-2">
          <ThemeStatusBadge
            :label="`Approval: ${partner?.approval_status || 'pending'}`"
            :tone="partner?.approval_status === 'approved' ? 'success' : 'warning'"
          />
          <ThemeStatusBadge
            :label="`KYC: ${partner?.kyc_status || 'pending'}`"
            :tone="partner?.kyc_status === 'verified' ? 'success' : 'info'"
          />
          <button
            type="button"
            class="px-4 py-2 text-xs sm:text-sm cursor-pointer"
            :class="uiProfile.dangerBtnClass"
            @click="handleLogout"
          >
            Logout
          </button>
        </div>
      </template>

      <template
        #default="{
          profile,
          cardClass,
          inputClass,
          primaryBtnClass,
          outlineBtnClass,
          subPanelClass,
        }"
      >
        <ThemeStatsGrid
          :columns="4"
          :items="[
            { key: 'total', label: 'Total Referrals', value: stats.totalReferrals || 0 },
            {
              key: 'applied',
              label: 'Applied Candidates',
              value: stats.appliedCount || 0,
              accent: 'primary',
            },
            {
              key: 'hires',
              label: 'Successful Hires',
              value: stats.joinedCount || 0,
              accent: 'success',
            },
            {
              key: 'earned',
              label: 'Total Earned',
              value: stats.totalEarned || 0,
              caption: `Paid: ${stats.paidAmount || 0}`,
            },
          ]"
        />

        <!-- Partner Subscription Plans -->
        <div class="p-6 space-y-4" :class="cardClass">
          <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
              <h2 class="text-base" :class="profile.headingClass">Referral Partner Subscription</h2>
              <p class="text-xs mt-1" :class="profile.mutedTextClass">
                Current Plan:
                <strong :class="profile.bodyTextClass">
                  {{ subscription?.plan?.name || 'Standard Free' }}
                </strong>
                • Status:
                <span class="capitalize font-semibold">{{ subscription?.status || 'active' }}</span>
                <span v-if="subscription?.ends_at">
                  • Valid until {{ new Date(subscription.ends_at).toLocaleDateString() }}
                </span>
              </p>
            </div>
          </div>

          <ThemeAlertBanner variant="success" :message="planMsg" />

          <div v-if="plans.length" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div
              v-for="pl in plans"
              :key="pl.id"
              class="p-4 flex flex-col justify-between gap-3"
              :class="subPanelClass"
            >
              <div>
                <h3 class="text-sm font-bold" :class="profile.headingClass">{{ pl.name }}</h3>
                <p class="text-xs mt-1" :class="profile.mutedTextClass">
                  {{ pl.currency }} {{ pl.price_monthly }}/mo • Max Active Jobs:
                  {{ pl.max_active_referral_jobs ?? 'Unlimited' }} • Submissions:
                  {{ pl.max_referral_submissions ?? 'Unlimited' }}
                </p>
              </div>
              <div class="flex flex-wrap gap-2">
                <button
                  type="button"
                  class="px-3 py-1.5 text-xs cursor-pointer"
                  :class="primaryBtnClass"
                  @click="subscribePlan(pl.id, 'monthly')"
                >
                  Monthly
                </button>
                <button
                  type="button"
                  class="px-3 py-1.5 text-xs cursor-pointer"
                  :class="outlineBtnClass"
                  @click="subscribePlan(pl.id, 'yearly')"
                >
                  Yearly ({{ pl.currency }} {{ pl.price_yearly }})
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- KYC Verification Form -->
        <form class="p-6 space-y-4" :class="cardClass" @submit.prevent="submitKyc">
          <h2 class="text-base" :class="profile.headingClass">KYC &amp; Payout Bank Details</h2>
          <ThemeAlertBanner variant="success" :message="kycMsg" />
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <input
              v-model="kycForm.pan_number"
              type="text"
              required
              placeholder="PAN / Tax ID"
              class="px-3 py-2 text-sm"
              :class="inputClass"
            />
            <input
              v-model="kycForm.bank_account_name"
              type="text"
              required
              placeholder="Account Holder"
              class="px-3 py-2 text-sm"
              :class="inputClass"
            />
            <input
              v-model="kycForm.bank_account_number"
              type="text"
              required
              placeholder="Account Number"
              class="px-3 py-2 text-sm"
              :class="inputClass"
            />
            <input
              v-model="kycForm.ifsc_code"
              type="text"
              required
              placeholder="IFSC / Routing"
              class="px-3 py-2 text-sm"
              :class="inputClass"
            />
            <input
              v-model="kycForm.upi_id"
              type="text"
              placeholder="UPI ID (Optional)"
              class="px-3 py-2 text-sm"
              :class="inputClass"
            />
            <button type="submit" class="px-4 py-2 text-sm cursor-pointer" :class="primaryBtnClass">
              Save KYC
            </button>
          </div>
        </form>
      </template>
    </PortalWorkspaceShell>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import PortalWorkspaceShell from '~/components/website/PortalWorkspaceShell.vue';
import ThemeAlertBanner from '~/components/ui/ThemeAlertBanner.vue';
import ThemeStatsGrid from '~/components/ui/ThemeStatsGrid.vue';
import ThemeStatusBadge from '~/components/ui/ThemeStatusBadge.vue';
import { portalFetch } from '~/utils/api';
import { getThemeProfile, normalizeThemeSlug } from '~/utils/themeTokens';

const { company, themeSlug } = useThemeConfig();
const { token, partner, logout } = useReferralAuth();
const uiProfile = computed(() => getThemeProfile(normalizeThemeSlug(themeSlug.value)));

definePageMeta({
  layout: false,
  middleware: 'referral-auth',
});

const stats = ref<Record<string, any>>({});
const subscription = ref<Record<string, any>>({});
const plans = ref<Array<Record<string, any>>>([]);
const planMsg = ref<string | null>(null);
const kycMsg = ref<string | null>(null);
const kycForm = reactive({
  pan_number: '',
  bank_account_name: '',
  bank_account_number: '',
  ifsc_code: '',
  upi_id: '',
});

const loadDash = async () => {
  const [res, plansRes] = await Promise.all([
    portalFetch<any>('/api/referral/dashboard', { token: token.value }),
    portalFetch<any>('/api/referral/plans', { token: token.value }),
  ]);
  stats.value = res?.data?.stats || {};
  subscription.value = res?.data?.subscription || {};
  plans.value = plansRes?.data || [];
  const docs = res?.data?.partner?.kyc_documents;
  if (docs) {
    kycForm.pan_number = docs.pan_number || '';
    kycForm.bank_account_name = docs.bank_account_name || '';
    kycForm.bank_account_number = docs.bank_account_number || '';
    kycForm.ifsc_code = docs.ifsc_code || '';
  }
};

const subscribePlan = async (planId: number, billingCycle: 'monthly' | 'yearly') => {
  planMsg.value = null;
  const res = await portalFetch<any>('/api/referral/plans/subscribe', {
    method: 'POST',
    token: token.value,
    body: { referral_partner_plan_id: planId, billing_cycle: billingCycle },
  });
  planMsg.value = res?.message || 'Plan updated.';
  await loadDash();
};

const submitKyc = async () => {
  const res = await portalFetch<any>('/api/referral/kyc', {
    method: 'POST',
    token: token.value,
    body: { ...kycForm },
  });
  kycMsg.value = res?.message || 'KYC submitted.';
};

const handleLogout = async () => {
  await logout();
  await navigateTo('/referral/login');
};

onMounted(loadDash);

useHead({
  title: computed(() => `Referral Dashboard - ${company.value?.name || 'Job Portal'}`),
});
</script>
