<template>
  <section
    v-if="isVisible"
    :class="[
      profile.pageBgClass,
      spacingClass,
      profile.fontClass,
      sectionFrameClass,
      'min-h-[65vh]',
    ]"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-8']">
      <div class="text-center max-w-2xl mx-auto space-y-2">
        <span :class="profile.kickerClass">{{ company?.name || 'Hiring Partners' }}</span>
        <h1 class="text-4xl mt-1" :class="profile.headingClass" :style="headingStyle">
          {{ headingText || 'Hiring Companies' }}
        </h1>
        <p class="text-base" :class="profile.mutedTextClass" :style="subheadingStyle">
          {{
            subheadingText ||
            `Verified employers and client partners actively hiring on ${company?.name || 'this portal'}.`
          }}
        </p>
      </div>

      <div
        v-if="showIndustryPills && industryOptions.length > 0"
        class="flex flex-wrap justify-center gap-2"
      >
        <button
          type="button"
          class="px-4 py-1.5 text-xs font-semibold transition cursor-pointer"
          :class="!selectedIndustry ? profile.primaryBtnClass : profile.outlineBtnClass"
          @click="selectedIndustry = ''"
        >
          All Industries
        </button>
        <button
          v-for="ind in industryOptions"
          :key="ind"
          type="button"
          class="px-4 py-1.5 text-xs font-semibold transition cursor-pointer"
          :class="selectedIndustry === ind ? profile.primaryBtnClass : profile.outlineBtnClass"
          @click="selectedIndustry = ind"
        >
          {{ ind }}
        </button>
      </div>

      <div v-if="pending" class="grid gap-6" :class="effectiveGridClass">
        <div v-for="i in 6" :key="i" class="p-6 animate-pulse space-y-3" :class="cardClass">
          <div class="h-12 w-12 rounded-xl bg-current opacity-15" />
          <div class="h-5 rounded w-2/3 bg-current opacity-15" />
          <div class="h-4 rounded w-full bg-current opacity-10" />
        </div>
      </div>

      <ThemeEmptyState
        v-else-if="filteredEmployers.length === 0"
        :theme-slug="themeSlug"
        icon="building"
        title="No active employers listed"
        description="Are you hiring? Register your organization workspace to feature openings here."
        action-label="Register Employer Account"
        action-to="/employer/register"
      />

      <div v-else class="grid gap-6" :class="effectiveGridClass">
        <div
          v-for="emp in filteredEmployers"
          :key="emp.id"
          class="p-6 flex flex-col justify-between gap-4"
          :class="[cardClass, profile.cardHoverClass]"
        >
          <div class="space-y-3">
            <div class="flex items-start justify-between gap-3">
              <div class="flex items-center gap-3 min-w-0">
                <img
                  v-if="emp.logo_url"
                  :src="emp.logo_url"
                  :alt="emp.company_name"
                  class="object-contain bg-white p-1 border border-current/15 shrink-0"
                  :class="logoSizeTokens.cardBoxClass"
                />
                <div
                  v-else
                  class="flex items-center justify-center shrink-0"
                  :class="[
                    profile.badgeClass,
                    logoSizeTokens.cardBoxClass,
                    logoSizeTokens.cardTextClass,
                  ]"
                >
                  {{ emp.company_name.slice(0, 2).toUpperCase() }}
                </div>
                <div class="min-w-0">
                  <h2 class="text-base truncate" :class="profile.headingClass">
                    {{ emp.company_name }}
                  </h2>
                  <p class="text-xs truncate" :class="profile.mutedTextClass">
                    {{ emp.industry?.name || emp.company_type || 'Employer Partner' }}
                  </p>
                </div>
              </div>
              <span
                v-if="showBadges && emp.is_verified"
                class="px-2.5 py-0.5 text-[11px] font-semibold bg-emerald-500/15 text-emerald-600 rounded-full shrink-0"
              >
                Verified
              </span>
            </div>

            <p v-if="emp.description" class="text-sm line-clamp-3" :class="profile.bodyTextClass">
              {{ emp.description }}
            </p>
            <p v-if="emp.location" class="text-xs" :class="profile.mutedTextClass">
              Location: {{ emp.location }}
            </p>
          </div>

          <div
            class="pt-4 border-t flex items-center justify-between text-xs font-semibold"
            :class="profile.dividerClass"
          >
            <span :class="profile.mutedTextClass">
              {{ emp.active_jobs_count || 0 }} Open Job(s)
            </span>
            <NuxtLink :to="`/jobs?employer_id=${emp.id}`" class="text-primary-600 hover:underline">
              View Jobs &rarr;
            </NuxtLink>
          </div>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';
import { getCurrentHostname, portalFetch } from '~/utils/api';
import ThemeEmptyState from './shared/ThemeEmptyState.vue';

const { company } = useThemeConfig();

const {
  isVisible,
  headingText,
  subheadingText,
  containerStyle,
  headingStyle,
  subheadingStyle,
  themeSlug,
  profile,
  cardClass,
  containerClass,
  sectionFrameClass,
  spacingClass,
  gridClass,
  layoutMode,
  showBadges,
  showIndustryPills,
  logoSizeTokens,
} = useResolvedSectionTheme('company-listings', {
  heading_text: 'Hiring Companies',
  subheading_text: 'Verified employers and client partners hiring across roles.',
});

const selectedIndustry = ref('');
const hostname = getCurrentHostname();

const { data: companiesData, pending } = await useAsyncData(
  `portal-companies-full-${hostname}`,
  async () => {
    try {
      const res = await portalFetch<any>('/api/portal/companies');
      return res?.data?.data || [];
    } catch {
      return [];
    }
  },
);

const employers = computed<any[]>(() => companiesData.value || []);

const industryOptions = computed(() => {
  const names = new Set<string>();
  for (const emp of employers.value) {
    if (emp.industry?.name) names.add(emp.industry.name);
  }
  return Array.from(names);
});

const filteredEmployers = computed(() => {
  if (!selectedIndustry.value) return employers.value;
  return employers.value.filter((emp) => emp.industry?.name === selectedIndustry.value);
});

const effectiveGridClass = computed(() =>
  layoutMode.value === 'list' ? 'grid-cols-1' : gridClass.value,
);
</script>
