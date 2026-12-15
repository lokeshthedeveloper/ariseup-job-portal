<template>
  <NuxtLayout name="theme">
    <PortalWorkspaceShell
      persona="referral"
      kicker="Commissions & Settlements"
      title="Commissions & Payout History"
      subtitle="Track milestone commissions earned and completed bank/UPI settlements."
    >
      <template #default="{ profile }">
        <ThemeDataTable
          title="Earned Commissions"
          :is-empty="commissions.length === 0"
          empty-title="No commissions earned yet"
          empty-description="Commissions appear here as your referred candidates progress through hiring milestones."
        >
          <template #head>
            <th class="py-2 pr-4">Candidate &amp; Job</th>
            <th class="py-2 pr-4">Net Amount</th>
            <th class="py-2 pr-4">Status</th>
            <th class="py-2">Earned Date</th>
          </template>
          <tr v-for="c in commissions" :key="c.id" :class="profile.tableRowClass">
            <td class="py-3 pr-4" :class="profile.headingClass">
              {{ c.referral?.candidate_name }} — {{ c.referral?.job_posting?.title }}
            </td>
            <td class="py-3 pr-4 font-bold" :class="profile.headingClass">
              {{ c.currency }} {{ c.net_amount }}
            </td>
            <td class="py-3 pr-4">
              <ThemeStatusBadge
                :label="String(c.status || 'pending')"
                :tone="c.status === 'paid' || c.status === 'approved' ? 'success' : 'info'"
              />
            </td>
            <td class="py-3 text-xs" :class="profile.mutedTextClass">
              {{ c.earned_at ? new Date(c.earned_at).toLocaleDateString() : '—' }}
            </td>
          </tr>
        </ThemeDataTable>

        <ThemeDataTable
          title="Payout Settlement History"
          :is-empty="payouts.length === 0"
          empty-title="No payouts settled yet"
          empty-description="Completed bank and UPI settlement transfers will be logged here."
        >
          <template #head>
            <th class="py-2 pr-4">Reference</th>
            <th class="py-2 pr-4">Method</th>
            <th class="py-2 pr-4">Amount</th>
            <th class="py-2 pr-4">Status</th>
            <th class="py-2">Settled At</th>
          </template>
          <tr v-for="p in payouts" :key="p.id" :class="profile.tableRowClass">
            <td class="py-3 pr-4">
              <span class="px-2 py-0.5 text-xs" :class="profile.codeChipClass">
                {{ p.payout_reference || 'PAY-' + p.id }}
              </span>
            </td>
            <td class="py-3 pr-4 uppercase text-xs" :class="profile.bodyTextClass">
              {{ p.payout_method }}
            </td>
            <td class="py-3 pr-4 font-bold" :class="profile.headingClass">
              {{ p.currency }} {{ p.amount }}
            </td>
            <td class="py-3 pr-4">
              <ThemeStatusBadge
                :label="String(p.status || 'pending')"
                :tone="p.status === 'paid' || p.status === 'settled' ? 'success' : 'warning'"
              />
            </td>
            <td class="py-3 text-xs" :class="profile.mutedTextClass">
              {{ p.paid_at ? new Date(p.paid_at).toLocaleDateString() : '—' }}
            </td>
          </tr>
        </ThemeDataTable>
      </template>
    </PortalWorkspaceShell>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import PortalWorkspaceShell from '~/components/website/PortalWorkspaceShell.vue';
import ThemeDataTable from '~/components/ui/ThemeDataTable.vue';
import ThemeStatusBadge from '~/components/ui/ThemeStatusBadge.vue';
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
