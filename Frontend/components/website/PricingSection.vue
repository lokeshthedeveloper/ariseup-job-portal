<template>
  <section
    v-if="isVisible"
    data-component="pricing-section"
    :class="[
      profile.pageBgClass,
      spacingClass,
      profile.fontClass,
      sectionFrameClass,
      'min-h-[65vh]',
    ]"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-10']">
      <div class="space-y-2" :class="sectionHeaderAlignClass(true)">
        <span :class="profile.kickerClass">{{ company?.name || 'Transparent Plans' }}</span>
        <h1 class="text-4xl mt-1" :class="profile.headingClass" :style="headingStyle">
          {{ headingText || 'Transparent Pricing Plans' }}
        </h1>
        <p class="text-base md:text-lg" :class="profile.mutedTextClass" :style="subheadingStyle">
          {{
            subheadingText ||
            `Flexible plans configured by ${company?.name || 'our team'} for employers, candidates, and referral partners.`
          }}
        </p>
      </div>

      <ThemeEmptyState
        v-if="!pricingEnabled"
        :theme-slug="themeSlug"
        title="Pricing Showcase Unavailable"
        description="Contact our team directly for current hiring packages and candidate services."
        action-label="Contact Us"
        action-to="/contact"
      />

      <template v-else>
        <div class="flex flex-wrap justify-center gap-2">
          <button
            v-for="tab in audienceTabs"
            :key="tab.value"
            type="button"
            class="px-5 py-2 text-xs font-semibold transition cursor-pointer"
            :class="
              selectedAudience === tab.value ? profile.primaryBtnClass : profile.outlineBtnClass
            "
            @click="selectedAudience = tab.value"
          >
            {{ tab.label }}
          </button>
        </div>

        <div v-if="pending" class="grid gap-6" :class="effectiveGridClass">
          <div v-for="i in 3" :key="i" class="p-8 animate-pulse space-y-4" :class="cardClass">
            <div class="h-6 bg-current opacity-15 rounded w-1/2" />
            <div class="h-10 bg-current opacity-15 rounded w-1/3" />
            <div class="h-4 bg-current opacity-10 rounded w-full" />
          </div>
        </div>

        <ThemeEmptyState
          v-else-if="plans.length === 0"
          :theme-slug="themeSlug"
          title="No pricing tiers configured"
          :description="`Reach out to ${company?.name || 'us'} for custom recruitment pricing.`"
          action-label="Request Quote"
          action-to="/contact"
        />

        <div v-else class="grid gap-6" :class="effectiveGridClass">
          <div
            v-for="plan in plans"
            :key="plan.id"
            class="p-8 flex flex-col justify-between gap-6 transition"
            :class="[
              cardClass,
              plan.is_popular ? 'ring-2 ring-primary-600 shadow-lg' : profile.cardHoverClass,
            ]"
            :style="cardSurfaceStyle"
          >
            <div class="space-y-5">
              <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-bold uppercase tracking-wider text-primary-600">
                  {{ audienceLabel(plan.audience) }}
                </span>
                <span
                  v-if="plan.badge_text || plan.is_popular"
                  class="px-3 py-0.5 text-xs font-bold"
                  :class="profile.badgeClass"
                >
                  {{ plan.badge_text || 'Popular' }}
                </span>
              </div>

              <div>
                <h2 class="text-2xl" :class="profile.headingClass">{{ plan.name }}</h2>
                <div class="mt-3 flex items-baseline gap-1">
                  <span class="text-3xl" :class="profile.headingClass">
                    {{ plan.currency }} {{ plan.price }}
                  </span>
                  <span class="text-sm" :class="profile.mutedTextClass"
                    >/ {{ plan.billing_cycle }}</span
                  >
                </div>
              </div>

              <ul
                class="space-y-2.5 pt-4 border-t text-sm"
                :class="[profile.dividerClass, profile.bodyTextClass]"
              >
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

            <div class="pt-4">
              <NuxtLink
                :to="ctaRoute(plan.audience)"
                class="block w-full text-center py-3 text-sm"
                :class="plan.is_popular ? buttonClass : profile.secondaryBtnClass"
                :style="buttonStyle"
              >
                {{ buttonText || 'Get Started' }}
              </NuxtLink>
            </div>
          </div>
        </div>
      </template>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';
import { usePermissions } from '~/composables/usePermissions';
import { getCurrentHostname, portalFetch } from '~/utils/api';
import { getGridColumnsClass } from '~/utils/themeTokens';
import ThemeEmptyState from './shared/ThemeEmptyState.vue';

const { company } = useThemeConfig();
const { hasFeature } = usePermissions();

const {
  isVisible,
  headingText,
  subheadingText,
  buttonText,
  containerStyle,
  headingStyle,
  subheadingStyle,
  buttonStyle,
  themeSlug,
  profile,
  cardClass,
  cardSurfaceStyle,
  buttonClass,
  containerClass,
  sectionFrameClass,
  spacingClass,
  columns,
  sectionHeaderAlignClass,
} = useResolvedSectionTheme('pricing-section', {
  heading_text: 'Transparent Pricing Plans',
  subheading_text: 'Flexible packages for employers, candidates, and referral partners.',
  button_text: 'Get Started',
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
const effectiveGridClass = computed(() => getGridColumnsClass(columns.value || '3'));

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
</script>
