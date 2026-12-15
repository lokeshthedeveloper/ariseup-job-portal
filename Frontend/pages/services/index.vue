<template>
  <NuxtLayout name="theme">
    <PortalWorkspaceShell
      kicker="Hyperlocal Services"
      :title="isHyperlocalEnabled ? t('hubTitle') : t('corporateNoticeTitle')"
      :subtitle="isHyperlocalEnabled ? t('hubSubtitle') : t('corporateNoticeBody')"
    >
      <template v-if="isHyperlocalEnabled" #header-actions>
        <div class="flex flex-wrap items-center gap-2">
          <button
            type="button"
            class="px-4 py-2 text-xs sm:text-sm cursor-pointer"
            :class="uiProfile.outlineBtnClass"
            @click="toggleLocale"
          >
            {{ locale === 'en' ? 'हिंदी में देखें (HI)' : 'Switch to English (EN)' }}
          </button>
          <NuxtLink
            to="/services/find"
            class="px-4 py-2 text-xs sm:text-sm"
            :class="uiProfile.primaryBtnClass"
          >
            {{ t('findHelpersBtn') }}
          </NuxtLink>
          <NuxtLink
            to="/services/reels"
            class="px-4 py-2 text-xs sm:text-sm"
            :class="uiProfile.outlineBtnClass"
          >
            {{ t('reelsBtn') }}
          </NuxtLink>
        </div>
      </template>

      <template #default="{ profile, cardClass, primaryBtnClass, subPanelClass }">
        <div
          v-if="!isHyperlocalEnabled"
          class="p-8 md:p-10 text-center space-y-4"
          :class="cardClass"
        >
          <h2 class="text-xl font-bold" :class="profile.headingClass">
            {{ t('corporateNoticeTitle') }}
          </h2>
          <p class="text-sm max-w-xl mx-auto" :class="profile.mutedTextClass">
            {{ t('corporateNoticeBody') }}
          </p>
          <div>
            <NuxtLink to="/jobs" class="inline-block px-6 py-2.5 text-sm" :class="primaryBtnClass">
              Browse Corporate Jobs
            </NuxtLink>
          </div>
        </div>

        <template v-else>
          <ThemeStatsGrid
            :columns="4"
            :items="[
              { key: 'helpers', label: 'Verified Helpers', value: stats.helpers_count },
              {
                key: 'jobs',
                label: 'Open Local Jobs',
                value: stats.open_jobs_count,
                accent: 'primary',
              },
              { key: 'reels', label: 'Work Reels', value: stats.reels_count, accent: 'success' },
              { key: 'cats', label: 'Service Categories', value: categories.length },
            ]"
          />

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <NuxtLink
              to="/seeker/dashboard"
              class="p-5 flex items-center justify-between gap-3 transition"
              :class="[cardClass, profile.motionClass]"
            >
              <div>
                <p
                  class="text-xs font-bold uppercase tracking-wider"
                  :class="profile.mutedTextClass"
                >
                  Workers
                </p>
                <p class="text-base font-bold mt-1" :class="profile.headingClass">
                  {{ t('seekerDashBtn') }} →
                </p>
              </div>
            </NuxtLink>
            <NuxtLink
              to="/provider/dashboard"
              class="p-5 flex items-center justify-between gap-3 transition"
              :class="[cardClass, profile.motionClass]"
            >
              <div>
                <p
                  class="text-xs font-bold uppercase tracking-wider"
                  :class="profile.mutedTextClass"
                >
                  Households / Clients
                </p>
                <p class="text-base font-bold mt-1" :class="profile.headingClass">
                  {{ t('providerDashBtn') }} →
                </p>
              </div>
            </NuxtLink>
          </div>

          <div class="space-y-4">
            <h2 class="text-lg sm:text-xl" :class="profile.headingClass">
              {{ t('categoriesHeading') }}
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
              <div v-for="cat in categories" :key="cat.id" class="p-5 space-y-3" :class="cardClass">
                <h3 class="text-base font-bold" :class="profile.headingClass">
                  {{ locale === 'hi' ? cat.name_hi : cat.name_en }}
                </h3>
                <p class="text-xs leading-relaxed" :class="profile.mutedTextClass">
                  {{ locale === 'hi' ? cat.description_hi : cat.description_en }}
                </p>
                <div class="flex flex-wrap gap-1.5">
                  <NuxtLink
                    v-for="sub in cat.children || []"
                    :key="sub.id"
                    :to="`/services/find?category_id=${sub.id}`"
                    class="px-2.5 py-1 text-[11px] font-semibold transition"
                    :class="subPanelClass"
                  >
                    {{ locale === 'hi' ? sub.name_hi : sub.name_en }}
                  </NuxtLink>
                </div>
              </div>
            </div>
          </div>
        </template>
      </template>
    </PortalWorkspaceShell>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import PortalWorkspaceShell from '~/components/website/PortalWorkspaceShell.vue';
import ThemeStatsGrid from '~/components/ui/ThemeStatsGrid.vue';
import { portalFetch } from '~/utils/api';
import { getThemeProfile, normalizeThemeSlug } from '~/utils/themeTokens';

definePageMeta({ layout: false });

const { company, themeSlug } = useThemeConfig();
const uiProfile = computed(() => getThemeProfile(normalizeThemeSlug(themeSlug.value)));
const { locale, isHyperlocalEnabled, toggleLocale, t } = useHyperlocalLocale();

const categories = ref<Array<Record<string, any>>>([]);
const stats = ref({ helpers_count: 0, open_jobs_count: 0, reels_count: 0 });

onMounted(async () => {
  if (!isHyperlocalEnabled.value) return;
  try {
    const res = await portalFetch<any>('/api/portal/services/overview');
    categories.value = res?.data?.categories || [];
    stats.value = res?.data?.stats || stats.value;
  } catch {
    // Graceful empty fallback if portal mode differs
  }
});

useHead({
  title: computed(() => `Home Services - ${company.value?.name || 'Job Portal'}`),
});
</script>
