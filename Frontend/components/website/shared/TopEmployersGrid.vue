<template>
  <div class="space-y-8">
    <div v-if="pending" class="grid gap-5" :class="effectiveGridClass">
      <div v-for="i in 4" :key="i" class="p-6 animate-pulse space-y-3" :class="cardClass">
        <div class="flex items-center gap-3">
          <div
            class="rounded-xl bg-current opacity-15 shrink-0"
            :class="logoSizeTokens.cardBoxClass"
          />
          <div class="flex-1 space-y-2">
            <div class="h-4 w-2/3 rounded bg-current opacity-15" />
            <div class="h-3 w-1/2 rounded bg-current opacity-10" />
          </div>
        </div>
        <div class="h-3 w-1/3 rounded bg-current opacity-10" />
      </div>
    </div>

    <div v-else-if="companies.length === 0" class="p-10 text-center space-y-3" :class="cardClass">
      <p class="text-base font-bold" :class="profile.headingClass">Hiring Employers Coming Soon</p>
      <p class="text-sm max-w-md mx-auto" :class="profile.mutedTextClass">
        Are you hiring? Register an employer workspace to feature your company logo and open roles.
      </p>
      <NuxtLink
        to="/employer/register"
        class="inline-block px-5 py-2.5 text-sm"
        :class="profile.primaryBtnClass"
      >
        Post Company Profile
      </NuxtLink>
    </div>

    <div v-else class="grid gap-5" :class="effectiveGridClass">
      <NuxtLink
        v-for="emp in companies"
        :key="emp.id"
        :to="`/jobs?employer_id=${emp.id}`"
        class="p-5 flex flex-col justify-between gap-4 transition-all group"
        :class="[cardClass, profile.cardHoverClass]"
      >
        <div class="flex items-start justify-between gap-3">
          <div class="flex items-center gap-3.5 min-w-0">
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
              <h3
                class="text-sm font-bold truncate flex items-center gap-1"
                :class="profile.headingClass"
              >
                <span class="truncate">{{ emp.company_name }}</span>
                <svg
                  v-if="showBadges && emp.is_verified"
                  class="w-4 h-4 text-primary-600 shrink-0"
                  fill="currentColor"
                  viewBox="0 0 20 20"
                  aria-label="Verified"
                >
                  <path
                    fill-rule="evenodd"
                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                    clip-rule="evenodd"
                  />
                </svg>
              </h3>
              <p class="text-xs truncate mt-0.5" :class="profile.mutedTextClass">
                {{ emp.industry?.name || emp.location || 'Hiring Partner' }}
              </p>
              <p
                v-if="emp.location"
                class="text-[11px] truncate opacity-80"
                :class="profile.mutedTextClass"
              >
                {{ emp.location }}
              </p>
            </div>
          </div>
        </div>

        <div
          class="pt-3 border-t flex items-center justify-between text-xs font-semibold"
          :class="profile.dividerClass"
        >
          <span :class="profile.mutedTextClass">{{ emp.active_jobs_count || 0 }} Open Jobs</span>
          <span class="text-primary-600 group-hover:translate-x-0.5 transition-transform">
            View Jobs &rarr;
          </span>
        </div>
      </NuxtLink>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import type { LogoSizeTokens } from '~/utils/themePatterns';
import { getCardVariantClass, getGridColumnsClass, getThemeProfile } from '~/utils/themeTokens';

const props = withDefaults(
  defineProps<{
    themeSlug?: string;
    columns?: string | number;
    cardStyle?: string;
    showBadges?: boolean;
    logoSizeTokens: LogoSizeTokens;
    limit?: number;
  }>(),
  {
    themeSlug: 'default-theme',
    columns: '4',
    cardStyle: '',
    showBadges: true,
    limit: 8,
  },
);

const profile = computed(() => getThemeProfile(props.themeSlug));
const cardClass = computed(() => getCardVariantClass(props.cardStyle, props.themeSlug));
const { companies, pending } = usePortalCompanies(props.limit);
const effectiveGridClass = computed(() => {
  if (!pending.value && companies.value.length === 1) return 'grid-cols-1';
  if (!pending.value && companies.value.length === 2) return 'grid-cols-1 sm:grid-cols-2';
  return getGridColumnsClass(String(props.columns || '4'));
});
</script>
