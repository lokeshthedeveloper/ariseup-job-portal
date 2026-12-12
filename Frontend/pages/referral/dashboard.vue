<template>
  <NuxtLayout name="theme">
    <PortalWorkspaceShell>
      <div class="space-y-6">
        <div
          class="flex flex-wrap items-center justify-between gap-4 bg-white p-6 rounded-2xl border border-slate-200 shadow-xs"
        >
          <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Referral Partner Dashboard</h1>
            <p class="text-sm text-slate-600">
              Code:
              <span class="font-mono font-bold text-primary-600">{{ partner?.referral_code }}</span>
              • Approval:
              <span class="capitalize font-semibold">{{ partner?.approval_status }}</span> • KYC:
              <span class="capitalize font-semibold">{{ partner?.kyc_status }}</span>
            </p>
          </div>
          <div class="flex flex-wrap gap-2">
            <NuxtLink
              to="/referral/links"
              class="px-4 py-2 bg-primary-600 text-white rounded-xl text-sm font-semibold"
              >Refer Candidates & Links</NuxtLink
            >
            <NuxtLink
              to="/referral/earnings"
              class="px-4 py-2 bg-white border border-slate-300 text-slate-700 rounded-xl text-sm font-semibold"
              >Earnings & Payouts</NuxtLink
            >
            <button
              type="button"
              @click="handleLogout"
              class="px-4 py-2 bg-slate-900 text-white rounded-xl text-sm font-semibold cursor-pointer"
            >
              Logout
            </button>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
          <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs">
            <p class="text-xs font-bold uppercase text-slate-500">Total Referrals</p>
            <p class="text-3xl font-extrabold text-slate-900 mt-2">
              {{ stats.totalReferrals || 0 }}
            </p>
          </div>
          <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs">
            <p class="text-xs font-bold uppercase text-slate-500">Applied Candidates</p>
            <p class="text-3xl font-extrabold text-primary-600 mt-2">
              {{ stats.appliedCount || 0 }}
            </p>
          </div>
          <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs">
            <p class="text-xs font-bold uppercase text-slate-500">Successful Hires</p>
            <p class="text-3xl font-extrabold text-emerald-600 mt-2">
              {{ stats.joinedCount || 0 }}
            </p>
          </div>
          <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs">
            <p class="text-xs font-bold uppercase text-slate-500">Total Earned / Pending</p>
            <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ stats.totalEarned || 0 }}</p>
            <p class="text-xs text-slate-500 mt-1">Paid: {{ stats.paidAmount || 0 }}</p>
          </div>
        </div>

        <!-- Partner Subscription Plans -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
          <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
              <h2 class="text-base font-bold text-slate-900">Referral Partner Subscription</h2>
              <p class="text-xs text-slate-600">
                Current Plan: <strong>{{ subscription?.plan?.name || 'Standard Free' }}</strong> •
                Status:
                <span class="capitalize font-semibold">{{ subscription?.status || 'active' }}</span>
                <span v-if="subscription?.ends_at">
                  • Valid until {{ new Date(subscription.ends_at).toLocaleDateString() }}</span
                >
              </p>
            </div>
          </div>
          <div
            v-if="planMsg"
            class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs"
          >
            {{ planMsg }}
          </div>
          <div v-if="plans.length" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div
              v-for="pl in plans"
              :key="pl.id"
              class="p-4 rounded-xl border border-slate-200 flex flex-col justify-between gap-3"
            >
              <div>
                <h3 class="font-bold text-slate-900">{{ pl.name }}</h3>
                <p class="text-xs text-slate-600 mt-1">
                  {{ pl.currency }} {{ pl.price_monthly }}/mo • Max Active Jobs:
                  {{ pl.max_active_referral_jobs ?? 'Unlimited' }} • Submissions:
                  {{ pl.max_referral_submissions ?? 'Unlimited' }}
                </p>
              </div>
              <div class="flex gap-2">
                <button
                  type="button"
                  @click="subscribePlan(pl.id, 'monthly')"
                  class="px-3 py-1.5 bg-primary-600 text-white rounded-lg text-xs font-semibold cursor-pointer"
                >
                  Monthly
                </button>
                <button
                  type="button"
                  @click="subscribePlan(pl.id, 'yearly')"
                  class="px-3 py-1.5 bg-slate-800 text-white rounded-lg text-xs font-semibold cursor-pointer"
                >
                  Yearly ({{ pl.currency }} {{ pl.price_yearly }})
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- KYC Verification Form -->
        <form
          @submit.prevent="submitKyc"
          class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4"
        >
          <h2 class="text-base font-bold text-slate-900">KYC & Payout Bank Details</h2>
          <div
            v-if="kycMsg"
            class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs"
          >
            {{ kycMsg }}
          </div>
          <div class="grid grid-cols-1 md:grid-cols-6 gap-3">
            <input
              v-model="kycForm.pan_number"
              type="text"
              required
              placeholder="PAN / Tax ID"
              class="px-3 py-2 border border-slate-300 rounded-xl text-sm"
            />
            <input
              v-model="kycForm.bank_account_name"
              type="text"
              required
              placeholder="Account Holder"
              class="px-3 py-2 border border-slate-300 rounded-xl text-sm"
            />
            <input
              v-model="kycForm.bank_account_number"
              type="text"
              required
              placeholder="Account Number"
              class="px-3 py-2 border border-slate-300 rounded-xl text-sm"
            />
            <input
              v-model="kycForm.ifsc_code"
              type="text"
              required
              placeholder="IFSC / Routing"
              class="px-3 py-2 border border-slate-300 rounded-xl text-sm"
            />
            <input
              v-model="kycForm.upi_id"
              type="text"
              placeholder="UPI ID (Optional)"
              class="px-3 py-2 border border-slate-300 rounded-xl text-sm"
            />
            <button
              type="submit"
              class="px-4 py-2 bg-primary-600 text-white font-semibold rounded-xl text-sm cursor-pointer"
            >
              Save KYC
            </button>
          </div>
        </form>
      </div>
    </PortalWorkspaceShell>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import PortalWorkspaceShell from '~/components/website/PortalWorkspaceShell.vue';
import { portalFetch } from '~/utils/api';

const { company } = useThemeConfig();
const { token, partner, logout } = useReferralAuth();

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
