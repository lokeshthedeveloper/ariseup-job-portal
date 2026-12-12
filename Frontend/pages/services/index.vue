<template>
  <NuxtLayout name="theme">
    <div class="py-12 bg-slate-50 min-h-[75vh]" :class="getSectionFrameClass(layoutStructure)">
      <div :class="[getLayoutContainerClass(layoutStructure), 'space-y-8']">
        <div
          v-if="!isHyperlocalEnabled"
          class="bg-white rounded-2xl border border-slate-200 p-10 text-center space-y-4"
        >
          <h1 class="text-2xl font-bold text-slate-900">{{ t('corporateNoticeTitle') }}</h1>
          <p class="text-sm text-slate-600">{{ t('corporateNoticeBody') }}</p>
          <NuxtLink
            to="/jobs"
            class="inline-block px-6 py-2.5 bg-primary-600 text-white font-semibold rounded-xl text-sm"
          >
            Browse Corporate Jobs
          </NuxtLink>
        </div>

        <template v-else>
          <div
            class="bg-white p-6 md:p-8 rounded-2xl border border-slate-200 shadow-xs flex flex-wrap items-center justify-between gap-4"
          >
            <div>
              <h1 class="text-2xl md:text-3xl font-extrabold text-slate-900">
                {{ t('hubTitle') }}
              </h1>
              <p class="text-sm text-slate-600 mt-1">{{ t('hubSubtitle') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
              <button
                type="button"
                @click="toggleLocale"
                class="px-4 py-2 bg-amber-100 hover:bg-amber-200 text-amber-900 font-bold rounded-xl text-sm cursor-pointer"
              >
                {{ locale === 'en' ? 'हिंदी में देखें (HI)' : 'Switch to English (EN)' }}
              </button>
              <NuxtLink
                to="/services/find"
                class="px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-xl text-sm"
              >
                {{ t('findHelpersBtn') }}
              </NuxtLink>
              <NuxtLink
                to="/services/reels"
                class="px-4 py-2 bg-white border border-slate-300 text-slate-700 font-semibold rounded-xl text-sm"
              >
                {{ t('reelsBtn') }}
              </NuxtLink>
            </div>
          </div>

          <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs">
              <p class="text-xs font-semibold text-slate-500 uppercase">Verified Helpers</p>
              <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ stats.helpers_count }}</p>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs">
              <p class="text-xs font-semibold text-slate-500 uppercase">Open Local Jobs</p>
              <p class="text-2xl font-extrabold text-primary-600 mt-1">
                {{ stats.open_jobs_count }}
              </p>
            </div>
            <NuxtLink
              to="/seeker/dashboard"
              class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs hover:border-primary-400"
            >
              <p class="text-xs font-semibold text-slate-500 uppercase">Workers</p>
              <p class="text-sm font-bold text-slate-900 mt-2">{{ t('seekerDashBtn') }} →</p>
            </NuxtLink>
            <NuxtLink
              to="/provider/dashboard"
              class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs hover:border-primary-400"
            >
              <p class="text-xs font-semibold text-slate-500 uppercase">Households / Clients</p>
              <p class="text-sm font-bold text-slate-900 mt-2">{{ t('providerDashBtn') }} →</p>
            </NuxtLink>
          </div>

          <div class="space-y-4">
            <h2 class="text-xl font-bold text-slate-900">{{ t('categoriesHeading') }}</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
              <div
                v-for="cat in categories"
                :key="cat.id"
                class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3"
              >
                <h3 class="font-bold text-slate-900 text-base">
                  {{ locale === 'hi' ? cat.name_hi : cat.name_en }}
                </h3>
                <p class="text-xs text-slate-600">
                  {{ locale === 'hi' ? cat.description_hi : cat.description_en }}
                </p>
                <div class="flex flex-wrap gap-1.5">
                  <NuxtLink
                    v-for="sub in cat.children || []"
                    :key="sub.id"
                    :to="`/services/find?category_id=${sub.id}`"
                    class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-primary-50 text-slate-700 hover:text-primary-700 text-[11px] font-semibold"
                  >
                    {{ locale === 'hi' ? sub.name_hi : sub.name_en }}
                  </NuxtLink>
                </div>
              </div>
            </div>
          </div>
        </template>
      </div>
    </div>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { portalFetch } from '~/utils/api';
import { getLayoutContainerClass, getSectionFrameClass } from '~/utils/themeTokens';

definePageMeta({ layout: false });

const { company, layoutStructure } = useThemeConfig();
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
