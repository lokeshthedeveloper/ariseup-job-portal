<template>
  <NuxtLayout name="theme">
    <PortalWorkspaceShell>
      <div class="space-y-6">
        <div
          class="flex flex-wrap items-center justify-between gap-4 bg-white p-6 rounded-2xl border border-slate-200 shadow-xs"
        >
          <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Commissions & Payout History</h1>
            <p class="text-sm text-slate-600">
              Track milestone commissions earned and completed bank/UPI settlements.
            </p>
          </div>
          <NuxtLink
            to="/referral/dashboard"
            class="px-4 py-2 bg-white border border-slate-300 rounded-xl text-sm font-semibold text-slate-700"
            >← Dashboard</NuxtLink
          >
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-3">
          <h2 class="text-base font-bold text-slate-900">Earned Commissions</h2>
          <p v-if="commissions.length === 0" class="text-sm text-slate-500">
            No commissions earned yet.
          </p>
          <div v-else class="overflow-x-auto">
            <table class="min-w-full text-sm text-left border-collapse">
              <thead>
                <tr class="border-b border-slate-200 text-xs uppercase text-slate-500">
                  <th class="py-2 pr-4">Candidate & Job</th>
                  <th class="py-2 pr-4">Net Amount</th>
                  <th class="py-2 pr-4">Status</th>
                  <th class="py-2">Earned Date</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="c in commissions" :key="c.id" class="border-b border-slate-100">
                  <td class="py-3 pr-4">
                    {{ c.referral?.candidate_name }} — {{ c.referral?.job_posting?.title }}
                  </td>
                  <td class="py-3 pr-4 font-bold">{{ c.currency }} {{ c.net_amount }}</td>
                  <td class="py-3 pr-4 capitalize">{{ c.status }}</td>
                  <td class="py-3 text-xs text-slate-500">
                    {{ c.earned_at ? new Date(c.earned_at).toLocaleDateString() : '—' }}
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-3">
          <h2 class="text-base font-bold text-slate-900">Payout Settlement History</h2>
          <p v-if="payouts.length === 0" class="text-sm text-slate-500">No payouts settled yet.</p>
          <div v-else class="overflow-x-auto">
            <table class="min-w-full text-sm text-left border-collapse">
              <thead>
                <tr class="border-b border-slate-200 text-xs uppercase text-slate-500">
                  <th class="py-2 pr-4">Reference</th>
                  <th class="py-2 pr-4">Method</th>
                  <th class="py-2 pr-4">Amount</th>
                  <th class="py-2 pr-4">Status</th>
                  <th class="py-2">Settled At</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="p in payouts" :key="p.id" class="border-b border-slate-100">
                  <td class="py-3 pr-4 font-mono text-xs">
                    {{ p.payout_reference || 'PAY-' + p.id }}
                  </td>
                  <td class="py-3 pr-4 uppercase text-xs">{{ p.payout_method }}</td>
                  <td class="py-3 pr-4 font-bold">{{ p.currency }} {{ p.amount }}</td>
                  <td class="py-3 pr-4 capitalize">{{ p.status }}</td>
                  <td class="py-3 text-xs text-slate-500">
                    {{ p.paid_at ? new Date(p.paid_at).toLocaleDateString() : '—' }}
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
import { computed, onMounted, ref } from 'vue';
import PortalWorkspaceShell from '~/components/website/PortalWorkspaceShell.vue';
import { portalFetch } from '~/utils/api';

const { company } = useThemeConfig();
const { token } = useReferralAuth();

definePageMeta({
  layout: false,
  middleware: 'referral-auth',
});

const commissions = ref<Array<Record<string, any>>>([]);
const payouts = ref<Array<Record<string, any>>>([]);

onMounted(async () => {
  const res = await portalFetch<any>('/api/referral/earnings', { token: token.value });
  commissions.value = res?.data?.commissions || [];
  payouts.value = res?.data?.payouts || [];
});

useHead({
  title: computed(() => `Referral Earnings - ${company.value?.name || 'Job Portal'}`),
});
</script>
