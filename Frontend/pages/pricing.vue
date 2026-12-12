<template>
  <NuxtLayout name="theme">
    <div class="py-16 bg-slate-50 min-h-[65vh]">
      <div class="container mx-auto px-4 max-w-6xl space-y-10">
        <div class="text-center max-w-2xl mx-auto space-y-3">
          <h1 class="text-4xl font-extrabold text-slate-900">Transparent Pricing Plans</h1>
          <p class="text-lg text-slate-600">
            Flexible plans configured by {{ company?.name || 'our team' }} for employers,
            candidates, and referral partners.
          </p>
        </div>

        <div
          v-if="!pricingEnabled"
          class="bg-white rounded-2xl border border-slate-200 p-10 text-center space-y-4"
        >
          <h2 class="text-xl font-bold text-slate-900">Pricing Showcase Unavailable</h2>
          <p class="text-sm text-slate-600">
            Contact our team directly for current hiring packages and candidate services.
          </p>
          <NuxtLink
            to="/contact"
            class="inline-block px-5 py-2.5 bg-primary-600 text-white rounded-xl text-sm font-semibold"
          >
            Contact Us
          </NuxtLink>
        </div>

        <template v-else>
          <div class="flex flex-wrap justify-center gap-2">
            <button
              v-for="tab in audienceTabs"
              :key="tab.value"
              type="button"
              @click="selectedAudience = tab.value"
              class="px-5 py-2 rounded-full text-sm font-semibold border transition cursor-pointer"
              :class="
                selectedAudience === tab.value
                  ? 'bg-primary-600 text-white border-primary-600 shadow-xs'
                  : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-100'
              "
            >
              {{ tab.label }}
            </button>
          </div>

          <div v-if="pending" class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div
              v-for="i in 3"
              :key="i"
              class="bg-white rounded-2xl border border-slate-200 p-8 animate-pulse space-y-4"
            >
              <div class="h-6 bg-slate-200 rounded w-1/2"></div>
              <div class="h-10 bg-slate-200 rounded w-1/3"></div>
              <div class="h-4 bg-slate-200 rounded w-full"></div>
              <div class="h-4 bg-slate-200 rounded w-5/6"></div>
            </div>
          </div>

          <div
            v-else-if="plans.length === 0"
            class="bg-white rounded-2xl border border-slate-200 p-12 text-center space-y-3"
          >
            <h2 class="text-xl font-bold text-slate-900">No pricing tiers configured</h2>
            <p class="text-sm text-slate-600">
              Reach out to {{ company?.name || 'us' }} for custom recruitment pricing.
            </p>
            <NuxtLink
              to="/contact"
              class="inline-block mt-2 px-5 py-2.5 bg-primary-600 text-white rounded-xl text-sm font-semibold"
            >
              Request Quote
            </NuxtLink>
          </div>

          <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <div
              v-for="plan in plans"
              :key="plan.id"
              class="bg-white rounded-2xl p-8 flex flex-col justify-between transition"
              :class="
                plan.is_popular
                  ? 'border-2 border-primary-600 shadow-lg'
                  : 'border border-slate-200 shadow-xs'
              "
            >
              <div class="space-y-5">
                <div class="flex items-center justify-between gap-2">
                  <span class="text-xs font-bold uppercase tracking-wider text-primary-600">
                    {{ audienceLabel(plan.audience) }}
                  </span>
                  <span
                    v-if="plan.badge_text || plan.is_popular"
                    class="px-3 py-0.5 rounded-full bg-primary-50 text-primary-700 text-xs font-bold"
                  >
                    {{ plan.badge_text || 'Popular' }}
                  </span>
                </div>

                <div>
                  <h2 class="text-2xl font-bold text-slate-900">{{ plan.name }}</h2>
                  <div class="mt-3 flex items-baseline gap-1">
                    <span class="text-3xl font-extrabold text-slate-900"
                      >{{ plan.currency }} {{ plan.price }}</span
                    >
                    <span class="text-sm text-slate-500">/ {{ plan.billing_cycle }}</span>
                  </div>
                </div>

                <ul class="space-y-2.5 pt-4 border-t border-slate-100 text-sm text-slate-700">
                  <li
                    v-for="(feat, idx) in plan.features || []"
                    :key="idx"
                    class="flex items-start gap-2"
                  >
                    <svg
                      class="w-5 h-5 text-emerald-500 shrink-0"
                      fill="none"
                      stroke="currentColor"
                      viewBox="0 0 24 24"
                    >
                      <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M5 13l4 4L19 7"
                      />
                    </svg>
                    <span>{{ feat }}</span>
                  </li>
                </ul>
              </div>

              <div class="pt-8">
                <NuxtLink
                  :to="ctaRoute(plan.audience)"
                  class="block w-full text-center py-3 rounded-xl font-semibold text-sm transition"
                  :class="
                    plan.is_popular
                      ? 'bg-primary-600 hover:bg-primary-700 text-white'
                      : 'bg-slate-900 hover:bg-slate-800 text-white'
                  "
                >
                  Get Started
                </NuxtLink>
              </div>
            </div>
          </div>
        </template>
      </div>
    </div>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';
import { usePermissions } from '~/composables/usePermissions';
import { getCurrentHostname, portalFetch } from '~/utils/api';

const { company } = useThemeConfig();
const { hasFeature } = usePermissions();

definePageMeta({
  layout: false,
});

interface PricingItem {
  id: number;
  audience: string;
  name: string;
  badge_text: string | null;
  price: string;
  currency: string;
  billing_cycle: string;
  features: string[] | null;
  is_popular: boolean;
}

const pricingEnabled = computed(() => hasFeature('pricing_list'));
const selectedAudience = ref('');

const audienceTabs = [
  { label: 'All Plans', value: '' },
  { label: 'Employers', value: 'employer' },
  { label: 'Candidates', value: 'employee' },
  { label: 'Referral Partners', value: 'referral' },
];

const hostname = getCurrentHostname();
const { data: plansData, pending } = await useAsyncData<PricingItem[]>(
  () => `portal-pricing-${hostname}-${selectedAudience.value}`,
  async () => {
    if (!pricingEnabled.value) return [];
    try {
      const res = await portalFetch<{ success: boolean; data: PricingItem[] }>(
        '/api/portal/pricing',
        {
          query: selectedAudience.value ? { audience: selectedAudience.value } : undefined,
        },
      );
      return res?.data || [];
    } catch {
      return [];
    }
  },
  { watch: [selectedAudience, pricingEnabled] },
);

const plans = computed(() => plansData.value || []);

const audienceLabel = (audience: string) => {
  if (audience === 'employer') return 'Employer';
  if (audience === 'employee') return 'Candidate';
  if (audience === 'referral') return 'Referral Partner';
  return audience;
};

const ctaRoute = (audience: string) => {
  if (audience === 'employer') return '/employer/register';
  if (audience === 'employee') return '/employee/register';
  if (audience === 'referral') return '/referral/register';
  return '/contact';
};

useHead({
  title: computed(() => `Pricing - ${company.value?.name || 'Job Portal'}`),
});
</script>
