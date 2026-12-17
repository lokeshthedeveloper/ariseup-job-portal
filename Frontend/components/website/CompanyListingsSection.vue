<template>
  <section
    v-if="isVisible"
    data-component="company-listings"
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
      <div class="space-y-2" :class="sectionHeaderAlignClass(true)">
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
          v-for="(emp, idx) in filteredEmployers"
          :key="emp.id"
          class="flex flex-col justify-between gap-4 transition-all"
          :class="companyDirectoryCardClass"
          :style="cardSurfaceStyle"
        >
          <template v-if="normalizedSlug === 'light-theme'">
            <div class="flex flex-col items-center text-center justify-between gap-4 h-full">
              <img
                v-if="emp.logo_url"
                :src="emp.logo_url"
                :alt="emp.company_name"
                class="max-h-11 w-auto object-contain"
              />
              <div
                v-else
                class="w-12 h-12 rounded-2xl bg-sky-50 border border-sky-100 text-primary-700 font-bold text-sm flex items-center justify-center"
              >
                {{ emp.company_name.slice(0, 2).toUpperCase() }}
              </div>
              <div
                class="w-full rounded-xl px-4 py-3 space-y-1"
                :class="idx % 2 === 0 ? 'bg-rose-50/80' : 'bg-sky-50/80'"
              >
                <h2 class="text-base font-bold text-slate-900 truncate">{{ emp.company_name }}</h2>
                <p class="text-xs text-slate-600 inline-flex items-center gap-1">
                  <span class="text-amber-500">&#9733;</span>
                  <span>{{ emp.active_jobs_count || 0 }} open jobs</span>
                </p>
              </div>
              <p v-if="emp.description || emp.location" class="text-xs text-slate-600 line-clamp-2">
                {{ emp.description || emp.location }}
              </p>
              <NuxtLink
                :to="`/jobs?employer_id=${emp.id}`"
                class="px-5 py-2 rounded-full bg-primary-50 hover:bg-primary-600 text-primary-700 hover:text-white text-xs font-bold transition"
              >
                View jobs
              </NuxtLink>
            </div>
          </template>
          <template v-else>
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
              <NuxtLink
                :to="`/jobs?employer_id=${emp.id}`"
                class="text-primary-600 hover:underline"
              >
                View Jobs &rarr;
              </NuxtLink>
            </div>
          </template>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';
import { getCurrentHostname, portalFetch } from '~/utils/api';
import { normalizeThemeSlug } from '~/utils/themeTokens';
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
  cardSurfaceStyle,
  containerClass,
  sectionFrameClass,
  spacingClass,
  gridClass,
  layoutMode,
  showBadges,
  showIndustryPills,
  logoSizeTokens,
  sectionHeaderAlignClass,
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

const effectiveGridClass = computed(() => {
  if (!pending.value && filteredEmployers.value.length === 1) return 'grid-cols-1 max-w-md mx-auto';
  return layoutMode.value === 'list' ? 'grid-cols-1' : gridClass.value;
});

const normalizedSlug = computed(() => normalizeThemeSlug(themeSlug.value));

const companyDirectoryCardClass = computed(() => {
  switch (normalizedSlug.value) {
    case 'light-theme':
      return 'rounded-2xl bg-white border border-slate-200 p-6 shadow-xs hover:shadow-lg';
    case 'bold':
      return 'bg-white border-4 border-slate-950 p-6 shadow-[6px_6px_0px_0px_rgba(15,23,42,1)]';
    case 'corporate-theme':
      return 'bg-white border border-slate-300 border-t-4 border-t-primary-700 p-6 rounded-none';
    case 'classic':
      return 'bg-white border border-stone-200 rounded-lg p-6 shadow-sm hover:border-primary-700';
    case 'creative':
      return 'rounded-3xl bg-white border-2 border-primary-100 p-6 shadow-sm hover:border-primary-400';
    case 'modern':
      return 'rounded-2xl bg-zinc-50 hover:bg-white border border-zinc-200 p-6 hover:border-zinc-950';
    case 'professional':
      return 'rounded-r-xl bg-white border border-slate-200 border-l-4 border-l-primary-600 p-6 shadow-xs';
    default:
      return `${cardClass.value} ${profile.value.cardHoverClass} p-6`;
  }
});
</script>
