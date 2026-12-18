<template>
  <NuxtLayout name="theme">
    <component
      :is="dashboardLayout"
      :company="employee?.company || company"
      :employee="employee"
      kicker="Account & Billing"
      page-title="Candidate Subscription & Billing"
      page-subtitle="Upgrade or renew your candidate membership via Razorpay or Stripe and download GST/tax invoices."
    >
      <template #default="{ profile, cardClass, buttonClass }">
        <div class="space-y-6">
          <ThemeAlertBanner variant="success" :message="statusMsg" />
          <ThemeAlertBanner variant="error" :message="errorMsg" />

          <EmployeeSubscriptionPanels
            v-model:selected-cycle="selectedCycle"
            :theme-slug="themeSlug"
            :theme-profile="profile"
            :card-class="cardClass"
            :button-class="buttonClass"
            :plans="plans"
            :active-subscription="activeSubscription"
            :transactions="transactions"
            :gateways="gateways"
            :processing-plan-id="processingPlanId"
            :cancelling="cancelling"
            :verifying-sandbox="verifyingSandbox"
            :active-sandbox-session="activeSandboxSession"
            @start-checkout="startCheckout"
            @complete-sandbox="completeSandbox"
            @close-sandbox="activeSandboxSession = null"
            @cancel-subscription="cancelSubscription"
            @download-invoice="downloadInvoice"
          />
        </div>
      </template>
    </component>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import EmployeeSubscriptionPanels, {
  type BillingCycle,
  type PublicGatewaySummary,
} from '~/components/portal/EmployeeSubscriptionPanels.vue';
import ThemeAlertBanner from '~/components/ui/ThemeAlertBanner.vue';
import { portalBlobFetch, portalFetch } from '~/utils/api';

definePageMeta({
  layout: false,
  middleware: 'employee-auth',
});

const route = useRoute();
const { company, resolveThemeComponent } = useThemeConfig();
const { token, employee, fetchEmployee } = useEmployeeAuth();
const { themeSlug } = useResolvedSectionTheme('employee-dashboard');
const dashboardLayout = computed(() => resolveThemeComponent('employee-dashboard'));

const statusMsg = ref<string | null>(null);
const errorMsg = ref<string | null>(null);
const selectedCycle = ref<BillingCycle>('monthly');
const plans = ref<Array<Record<string, any>>>([]);
const activeSubscription = ref<Record<string, any> | null>(null);
const transactions = ref<Array<Record<string, any>>>([]);
const gateways = ref<Record<string, PublicGatewaySummary>>({});
const processingPlanId = ref<number | null>(null);
const cancelling = ref(false);
const verifyingSandbox = ref(false);
const activeSandboxSession = ref<Record<string, any> | null>(null);

const loadSubscriptionState = async () => {
  try {
    const res = await portalFetch<any>('/api/employee/subscription', { token: token.value });
    const data = res?.data || {};
    plans.value = data.plans || [];
    activeSubscription.value = data.active_subscription || null;
    transactions.value = data.transactions || [];
    gateways.value = data.payment_gateways || {};
  } catch (err: any) {
    errorMsg.value = err?.data?.message || 'Unable to load candidate subscription details.';
  }
};

const loadRazorpayCheckoutScript = async (): Promise<boolean> => {
  if (!import.meta.client) return false;
  if ((window as any).Razorpay) return true;

  return await new Promise((resolve) => {
    const script = document.createElement('script');
    script.src = 'https://checkout.razorpay.com/v1/checkout.js';
    script.async = true;
    script.onload = () => resolve(true);
    script.onerror = () => resolve(false);
    document.head.appendChild(script);
  });
};

const openLiveRazorpayModal = async (session: Record<string, any>) => {
  const loaded = await loadRazorpayCheckoutScript();
  const RazorpayCtor = import.meta.client ? (window as any).Razorpay : null;
  if (!loaded || !RazorpayCtor) {
    errorMsg.value = 'Unable to load Razorpay Checkout script. Please check network access.';
    return;
  }

  const rzp = new RazorpayCtor({
    key: session.razorpay?.key_id,
    amount: session.razorpay?.amount_paise,
    currency: session.razorpay?.currency || session.currency,
    name: company.value?.name || 'Job Portal',
    description: session.razorpay?.description || session.plan?.name || 'Candidate Subscription',
    order_id: session.razorpay?.order_id,
    prefill: session.prefill || {},
    handler: async (response: {
      razorpay_order_id: string;
      razorpay_payment_id: string;
      razorpay_signature: string;
    }) => {
      try {
        const verifyRes = await portalFetch<any>('/api/employee/subscription/verify', {
          method: 'POST',
          token: token.value,
          body: {
            session_token: session.session_token,
            razorpay_order_id: response.razorpay_order_id,
            razorpay_payment_id: response.razorpay_payment_id,
            razorpay_signature: response.razorpay_signature,
          },
        });
        statusMsg.value = verifyRes?.message || 'Razorpay subscription payment confirmed.';
        await Promise.all([loadSubscriptionState(), fetchEmployee(true)]);
      } catch (err: any) {
        errorMsg.value = err?.data?.message || 'Razorpay payment verification failed.';
      }
    },
  });

  rzp.open();
};

const startCheckout = async (planId: number, gateway: 'razorpay' | 'stripe') => {
  errorMsg.value = null;
  statusMsg.value = null;
  processingPlanId.value = planId;
  try {
    const res = await portalFetch<any>('/api/employee/subscription/checkout', {
      method: 'POST',
      token: token.value,
      body: {
        plan_id: planId,
        billing_cycle: selectedCycle.value,
        gateway,
        return_base_url: '/employee/subscription',
      },
    });
    const session = res?.data;
    if (!session) return;

    if (
      gateway === 'stripe' &&
      session.mode === 'live' &&
      session.checkout_url &&
      import.meta.client
    ) {
      window.location.href = session.checkout_url;
      return;
    }

    if (gateway === 'razorpay' && session.mode === 'live' && session.razorpay?.key_id) {
      await openLiveRazorpayModal(session);
      return;
    }

    activeSandboxSession.value = session;
  } catch (err: any) {
    errorMsg.value = err?.data?.message || `Unable to initiate ${gateway} checkout.`;
  } finally {
    processingPlanId.value = null;
  }
};

const completeSandbox = async (outcome: 'paid' | 'failed' | 'cancelled') => {
  if (!activeSandboxSession.value) return;
  verifyingSandbox.value = true;
  errorMsg.value = null;
  statusMsg.value = null;
  try {
    const res = await portalFetch<any>('/api/employee/subscription/verify', {
      method: 'POST',
      token: token.value,
      body: {
        session_token: activeSandboxSession.value.session_token,
        outcome,
      },
    });
    activeSandboxSession.value = null;
    if (res?.success) {
      statusMsg.value = res.message || 'Candidate subscription updated.';
      await Promise.all([loadSubscriptionState(), fetchEmployee(true)]);
    } else {
      errorMsg.value = res?.message || 'Payment was not completed.';
      await loadSubscriptionState();
    }
  } catch (err: any) {
    activeSandboxSession.value = null;
    errorMsg.value = err?.data?.message || 'Payment failed.';
    await loadSubscriptionState();
  } finally {
    verifyingSandbox.value = false;
  }
};

const cancelSubscription = async (immediate: boolean) => {
  cancelling.value = true;
  errorMsg.value = null;
  statusMsg.value = null;
  try {
    const res = await portalFetch<any>('/api/employee/subscription/cancel', {
      method: 'POST',
      token: token.value,
      body: { immediate },
    });
    statusMsg.value = res?.message || 'Subscription renewal updated.';
    await loadSubscriptionState();
  } catch (err: any) {
    errorMsg.value = err?.data?.message || 'Unable to cancel subscription.';
  } finally {
    cancelling.value = false;
  }
};

const downloadInvoice = async (invoiceId: number, invoiceNumber: string) => {
  if (!import.meta.client) return;
  try {
    const response = await portalBlobFetch(
      `/api/employee/subscription/invoices/${invoiceId}/pdf`,
      token.value,
    );
    if (!response.ok) {
      throw new Error('Unable to download invoice');
    }
    const blob = await response.blob();
    const url = window.URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = `${invoiceNumber || `invoice-${invoiceId}`}.pdf`;
    document.body.appendChild(link);
    link.click();
    link.remove();
    window.URL.revokeObjectURL(url);
  } catch {
    errorMsg.value = 'Unable to download invoice PDF right now.';
  }
};

onMounted(async () => {
  const sessionToken =
    typeof route.query.session_token === 'string' ? route.query.session_token : '';
  const stripeSessionId =
    typeof route.query.stripe_session_id === 'string' ? route.query.stripe_session_id : '';
  const cancelledStripe = route.query.stripe === 'cancelled';

  if (cancelledStripe) {
    errorMsg.value = 'Stripe checkout was cancelled.';
  } else if (sessionToken && stripeSessionId) {
    try {
      const verifyRes = await portalFetch<any>('/api/employee/subscription/verify', {
        method: 'POST',
        token: token.value,
        body: {
          session_token: sessionToken,
          stripe_session_id: stripeSessionId,
        },
      });
      if (verifyRes?.success) {
        statusMsg.value = verifyRes.message || 'Stripe subscription activated.';
        await fetchEmployee(true);
      }
    } catch (err: any) {
      errorMsg.value = err?.data?.message || 'Unable to verify Stripe checkout return.';
    }
  }

  await loadSubscriptionState();
});

useHead({ title: 'Candidate Subscription & Billing' });
</script>
