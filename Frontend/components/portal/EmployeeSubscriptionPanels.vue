<template>
  <div class="space-y-6">
    <!-- Active Subscription Status Summary -->
    <div
      class="p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4"
      :class="cardClass"
    >
      <div class="space-y-1">
        <span :class="themeProfile.kickerClass">Candidate Membership</span>
        <div class="flex items-center gap-2.5 flex-wrap">
          <h2 class="text-xl" :class="themeProfile.headingClass">
            {{ activeSubscription?.plan_name || 'Standard Free Account' }}
          </h2>
          <ThemeStatusBadge
            :label="activeSubscription ? `${activeSubscription.status}` : 'free'"
            :tone="activeSubscription?.status === 'active' ? 'success' : 'neutral'"
            dot
          />
          <ThemeStatusBadge
            v-if="activeSubscription?.gateway"
            :label="`via ${String(activeSubscription.gateway).toUpperCase()}`"
            tone="primary"
          />
        </div>
        <p v-if="activeSubscription?.ends_at" class="text-xs" :class="themeProfile.mutedTextClass">
          Billing Cycle:
          <span class="capitalize font-semibold">{{ activeSubscription.billing_cycle }}</span>
          &bull; Valid until {{ new Date(activeSubscription.ends_at).toLocaleDateString() }}
          <span v-if="!activeSubscription.auto_renew" class="text-amber-500 font-semibold">
            &bull; Auto-renewal paused
          </span>
        </p>
        <p v-else class="text-xs" :class="themeProfile.mutedTextClass">
          Upgrade with Razorpay or Stripe to unlock featured career profile badges, extra downloads,
          and AI resume tools.
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <button
          v-if="activeSubscription && activeSubscription.auto_renew"
          type="button"
          class="px-4 py-2 text-xs font-semibold cursor-pointer"
          :class="themeProfile.outlineBtnClass"
          :disabled="cancelling"
          @click="$emit('cancelSubscription', false)"
        >
          {{ cancelling ? 'Updating...' : 'Cancel Auto-Renewal' }}
        </button>
      </div>
    </div>

    <!-- Gateway Status & Billing Cycle Controls -->
    <div
      class="p-5 flex flex-col md:flex-row md:items-center justify-between gap-4"
      :class="cardClass"
    >
      <div class="flex flex-wrap items-center gap-2.5 text-xs">
        <span class="font-bold uppercase tracking-wider" :class="themeProfile.mutedTextClass">
          Gateways:
        </span>
        <ThemeStatusBadge
          :label="`Razorpay: ${gatewayStatusLabel(gateways.razorpay)}`"
          :tone="gateways.razorpay?.is_enabled ? 'success' : 'danger'"
          dot
        />
        <ThemeStatusBadge
          :label="`Stripe: ${gatewayStatusLabel(gateways.stripe)}`"
          :tone="gateways.stripe?.is_enabled ? 'primary' : 'danger'"
          dot
        />
      </div>

      <div class="flex items-center gap-1.5 flex-wrap">
        <span class="text-xs font-semibold mr-1" :class="themeProfile.mutedTextClass">Cycle:</span>
        <button
          v-for="cycle in cycleOptions"
          :key="cycle.value"
          type="button"
          class="px-3.5 py-1.5 text-xs font-semibold transition cursor-pointer"
          :class="selectedCycle === cycle.value ? buttonClass : themeProfile.outlineBtnClass"
          @click="$emit('update:selectedCycle', cycle.value)"
        >
          {{ cycle.label }}
        </button>
      </div>
    </div>

    <!-- Available Candidate Subscription Plans -->
    <ThemeEmptyState
      v-if="plans.length === 0"
      :theme-slug="themeSlug"
      title="No candidate subscription plans available yet"
      description="Contact your portal administrator to configure candidate upgrade plans or check back soon."
      action-label="Browse Jobs"
      action-to="/jobs"
    />

    <div v-else class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
      <div
        v-for="plan in plans"
        :key="plan.id"
        class="p-6 flex flex-col justify-between gap-5 transition"
        :class="[
          cardClass,
          isCurrentPlan(plan.id) ? 'ring-2 ring-primary-600' : themeProfile.cardHoverClass,
        ]"
      >
        <div class="space-y-4">
          <div class="flex items-center justify-between gap-2">
            <span :class="themeProfile.kickerClass">{{ plan.tier || 'Plan' }}</span>
            <ThemeStatusBadge v-if="isCurrentPlan(plan.id)" label="Current Plan" tone="success" />
          </div>

          <div>
            <h3 class="text-xl" :class="themeProfile.headingClass">{{ plan.name }}</h3>
            <div class="mt-2 flex items-baseline gap-1">
              <span class="text-3xl font-bold" :class="themeProfile.headingClass">
                {{ plan.currency || 'INR' }} {{ formattedCyclePrice(plan) }}
              </span>
              <span class="text-xs" :class="themeProfile.mutedTextClass">
                / {{ selectedCycle }}
              </span>
            </div>
            <p v-if="plan.description" class="text-xs mt-2" :class="themeProfile.bodyTextClass">
              {{ plan.description }}
            </p>
          </div>

          <ul
            class="space-y-1.5 pt-3 border-t text-xs"
            :class="[themeProfile.dividerClass, themeProfile.bodyTextClass]"
          >
            <li>
              Resume Downloads:
              <strong>{{ plan.max_resume_downloads ?? 'Unlimited' }}</strong>
            </li>
            <li>
              AI Career Tools:
              <strong>{{ plan.allow_ai_features ? 'Included' : 'Standard' }}</strong>
            </li>
            <li>
              Support Level:
              <strong class="capitalize">{{ plan.support_level || 'standard' }}</strong>
            </li>
          </ul>
        </div>

        <div class="space-y-2 pt-2">
          <p
            v-if="!gateways.razorpay?.is_enabled && !gateways.stripe?.is_enabled"
            class="text-xs text-amber-600 font-medium"
          >
            Online payments are currently disabled on this portal.
          </p>

          <button
            v-if="gateways.razorpay?.is_enabled"
            type="button"
            class="w-full py-2.5 px-4 text-xs font-semibold cursor-pointer disabled:opacity-50"
            :class="buttonClass"
            :disabled="processingPlanId === plan.id"
            @click="$emit('startCheckout', plan.id, 'razorpay')"
          >
            {{
              processingPlanId === plan.id
                ? 'Starting Checkout...'
                : isCurrentPlan(plan.id)
                  ? `Renew with Razorpay (${gateways.razorpay.mode})`
                  : `Pay with Razorpay (${gateways.razorpay.mode})`
            }}
          </button>

          <button
            v-if="gateways.stripe?.is_enabled"
            type="button"
            class="w-full py-2.5 px-4 text-xs font-semibold cursor-pointer disabled:opacity-50"
            :class="themeProfile.outlineBtnClass"
            :disabled="processingPlanId === plan.id"
            @click="$emit('startCheckout', plan.id, 'stripe')"
          >
            {{
              processingPlanId === plan.id
                ? 'Starting Checkout...'
                : isCurrentPlan(plan.id)
                  ? `Renew with Stripe (${gateways.stripe.mode})`
                  : `Pay with Stripe (${gateways.stripe.mode})`
            }}
          </button>
        </div>
      </div>
    </div>

    <!-- Payment History & Invoices -->
    <div class="p-6 space-y-4" :class="cardClass">
      <div class="flex items-center justify-between gap-2">
        <div>
          <span :class="themeProfile.kickerClass">Billing Ledger</span>
          <h3 class="text-lg" :class="themeProfile.headingClass">Transactions &amp; Invoices</h3>
        </div>
      </div>

      <p v-if="transactions.length === 0" class="text-sm" :class="themeProfile.mutedTextClass">
        No candidate subscription transactions recorded yet.
      </p>

      <div v-else class="overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead
            class="border-b uppercase"
            :class="[themeProfile.dividerClass, themeProfile.mutedTextClass]"
          >
            <tr>
              <th class="py-2 pr-3">Order</th>
              <th class="py-2 pr-3">Plan</th>
              <th class="py-2 pr-3">Gateway</th>
              <th class="py-2 pr-3">Total</th>
              <th class="py-2 pr-3">Status</th>
              <th class="py-2 text-right">Invoice</th>
            </tr>
          </thead>
          <tbody class="divide-y" :class="themeProfile.dividerClass">
            <tr v-for="txn in transactions" :key="txn.id" :class="themeProfile.bodyTextClass">
              <td class="py-3 pr-3 font-medium">
                <div>{{ txn.order_reference }}</div>
                <span v-if="txn.paid_at" class="text-[11px]" :class="themeProfile.mutedTextClass">
                  {{ new Date(txn.paid_at).toLocaleDateString() }}
                </span>
              </td>
              <td class="py-3 pr-3">
                {{ txn.plan_name || 'Candidate Plan' }}
                <span v-if="txn.billing_cycle" class="capitalize opacity-75">
                  ({{ txn.billing_cycle }})
                </span>
              </td>
              <td class="py-3 pr-3 uppercase font-semibold">{{ txn.gateway }}</td>
              <td class="py-3 pr-3 font-semibold">
                {{ txn.currency }} {{ Number(txn.total_amount).toFixed(2) }}
              </td>
              <td class="py-3 pr-3">
                <ThemeStatusBadge
                  :label="txn.status"
                  :tone="
                    txn.status === 'paid'
                      ? 'success'
                      : txn.status === 'failed'
                        ? 'danger'
                        : 'neutral'
                  "
                />
              </td>
              <td class="py-3 text-right">
                <button
                  v-if="txn.invoice"
                  type="button"
                  class="px-3 py-1 text-xs font-semibold cursor-pointer"
                  :class="themeProfile.outlineBtnClass"
                  @click="$emit('downloadInvoice', txn.invoice.id, txn.invoice.invoice_number)"
                >
                  {{ txn.invoice.invoice_number }} (PDF)
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Built-in Sandbox Test Payment Modal (for Razorpay / Stripe Sandbox) -->
    <ThemeModal
      :open="Boolean(activeSandboxSession)"
      :theme-slug="themeSlug"
      :title="`${String(activeSandboxSession?.gateway || 'razorpay').toUpperCase()} Sandbox Checkout`"
      subtitle="Simulated payment gateway test dialog (no real charge)."
      @close="$emit('closeSandbox')"
    >
      <div v-if="activeSandboxSession" class="space-y-4 text-sm">
        <div
          class="p-4 rounded-xl border space-y-2"
          :class="[themeProfile.dividerClass, themeProfile.bodyTextClass]"
        >
          <div class="flex justify-between">
            <span>Plan</span>
            <strong>
              {{ activeSandboxSession.plan?.name }} ({{ activeSandboxSession.plan?.billing_cycle }})
            </strong>
          </div>
          <div v-if="activeSandboxSession.razorpay?.order_id" class="flex justify-between text-xs">
            <span>Order ID</span>
            <code>{{ activeSandboxSession.razorpay.order_id }}</code>
          </div>
          <div class="flex justify-between">
            <span>Subtotal</span>
            <span>
              {{ activeSandboxSession.currency }}
              {{ Number(activeSandboxSession.amount).toFixed(2) }}
            </span>
          </div>
          <div class="flex justify-between">
            <span>Tax</span>
            <span>
              {{ activeSandboxSession.currency }}
              {{ Number(activeSandboxSession.tax_amount).toFixed(2) }}
            </span>
          </div>
          <div
            class="flex justify-between pt-2 border-t text-base font-bold"
            :class="themeProfile.dividerClass"
          >
            <span>Total Payable</span>
            <span>
              {{ activeSandboxSession.currency }}
              {{ Number(activeSandboxSession.total_amount).toFixed(2) }}
            </span>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
          <button
            type="button"
            class="sm:col-span-2 py-2.5 px-4 text-xs font-semibold cursor-pointer disabled:opacity-50"
            :class="buttonClass"
            :disabled="verifyingSandbox"
            @click="$emit('completeSandbox', 'paid')"
          >
            {{ verifyingSandbox ? 'Confirming...' : 'Simulate Paid & Activate Plan' }}
          </button>
          <button
            type="button"
            class="py-2 px-4 text-xs font-semibold cursor-pointer border border-rose-300 text-rose-600 rounded-lg"
            :disabled="verifyingSandbox"
            @click="$emit('completeSandbox', 'failed')"
          >
            Simulate Failed Payment
          </button>
          <button
            type="button"
            class="py-2 px-4 text-xs font-semibold cursor-pointer"
            :class="themeProfile.outlineBtnClass"
            :disabled="verifyingSandbox"
            @click="$emit('completeSandbox', 'cancelled')"
          >
            Cancel Checkout
          </button>
        </div>
      </div>
    </ThemeModal>
  </div>
</template>

<script setup lang="ts">
import ThemeEmptyState from '~/components/website/shared/ThemeEmptyState.vue';
import ThemeModal from '~/components/ui/ThemeModal.vue';
import ThemeStatusBadge from '~/components/ui/ThemeStatusBadge.vue';

export type BillingCycle = 'monthly' | 'quarterly' | 'yearly';

export interface PublicGatewaySummary {
  provider: 'stripe' | 'razorpay';
  display_name: string;
  is_enabled: boolean;
  env_enabled: boolean;
  mode: 'sandbox' | 'live';
  live_configured: boolean;
  public_key: string | null;
  currency: string;
  tax_rate: number;
}

const props = defineProps<{
  themeSlug: string;
  themeProfile: Record<string, any>;
  cardClass: string;
  buttonClass: string;
  plans: Array<Record<string, any>>;
  activeSubscription: Record<string, any> | null;
  transactions: Array<Record<string, any>>;
  gateways: Record<string, PublicGatewaySummary>;
  selectedCycle: BillingCycle;
  processingPlanId: number | null;
  cancelling: boolean;
  verifyingSandbox: boolean;
  activeSandboxSession: Record<string, any> | null;
}>();

defineEmits<{
  'update:selectedCycle': [value: BillingCycle];
  startCheckout: [planId: number, gateway: 'razorpay' | 'stripe'];
  completeSandbox: [outcome: 'paid' | 'failed' | 'cancelled'];
  closeSandbox: [];
  cancelSubscription: [immediate: boolean];
  downloadInvoice: [invoiceId: number, invoiceNumber: string];
}>();

const cycleOptions: Array<{ value: BillingCycle; label: string }> = [
  { value: 'monthly', label: 'Monthly' },
  { value: 'quarterly', label: 'Quarterly' },
  { value: 'yearly', label: 'Yearly' },
];

const isCurrentPlan = (planId: number) =>
  Number(props.activeSubscription?.plan_id) === Number(planId);

const formattedCyclePrice = (plan: Record<string, any>): string => {
  if (props.selectedCycle === 'quarterly') {
    const q = Number(plan.price_quarterly || 0);
    return (q > 0 ? q : Number(plan.price_monthly || 0) * 3).toFixed(0);
  }
  if (props.selectedCycle === 'yearly') {
    return Number(plan.price_yearly || 0).toFixed(0);
  }
  return Number(plan.price_monthly || 0).toFixed(0);
};

const gatewayStatusLabel = (gw?: PublicGatewaySummary): string => {
  if (!gw || !gw.is_enabled) return 'Disabled';
  return gw.mode === 'live' ? 'Live' : 'Sandbox';
};
</script>
