<template>
  <NuxtLayout name="theme">
    <div v-if="cmsPage" class="py-14 bg-slate-50 min-h-[60vh]">
      <div class="container mx-auto px-4 max-w-4xl">
        <article class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
          <img
            v-if="cmsPage.featured_image"
            :src="cmsPage.featured_image"
            :alt="cmsPage.title"
            class="w-full max-h-96 object-cover"
          />
          <div class="p-8 space-y-5">
            <h1 class="text-3xl font-extrabold text-slate-900">{{ cmsPage.title }}</h1>
            <div class="text-slate-700 leading-relaxed whitespace-pre-line">
              {{ cmsPage.content }}
            </div>
          </div>
        </article>
      </div>
    </div>

    <div v-else class="py-16 bg-slate-50 min-h-[60vh] flex items-center justify-center">
      <div class="container mx-auto px-4 max-w-3xl text-center space-y-6">
        <div
          class="w-20 h-20 mx-auto bg-indigo-50 border border-indigo-100 rounded-2xl flex items-center justify-center shadow-xs"
        >
          <span class="text-2xl font-extrabold text-indigo-600">404</span>
        </div>
        <h1 class="text-3xl font-extrabold text-slate-900">Page Not Found</h1>
        <p class="text-base text-slate-600 max-w-xl mx-auto leading-relaxed">
          The page <span class="font-mono text-slate-800">/{{ rawSlug }}</span> could not be found
          on {{ company?.name || 'this portal' }}.
        </p>
        <div class="pt-4 flex flex-wrap items-center justify-center gap-4">
          <NuxtLink
            to="/"
            class="px-6 py-3 bg-primary-600 text-white font-semibold rounded-xl hover:bg-primary-700 transition-all shadow-md"
          >
            Back to Home
          </NuxtLink>
          <NuxtLink
            to="/jobs"
            class="px-6 py-3 bg-white text-slate-700 font-semibold border border-slate-300 rounded-xl hover:bg-slate-50 transition-all"
          >
            Browse Jobs
          </NuxtLink>
        </div>
      </div>
    </div>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { setResponseStatus } from 'h3';
import { getCurrentHostname, portalFetch } from '~/utils/api';

const route = useRoute();
const { company } = useThemeConfig();

definePageMeta({
  layout: false,
});

const rawSlug = computed(() =>
  Array.isArray(route.params.slug) ? route.params.slug.join('/') : route.params.slug || '',
);

interface CmsPagePayload {
  id: number;
  title: string;
  slug: string;
  content: string | null;
  featured_image: string | null;
  meta_title: string | null;
  meta_description: string | null;
}

const hostname = getCurrentHostname();
const { data: cmsPage } = await useAsyncData<CmsPagePayload | null>(
  `fallback-cms-${hostname}-${rawSlug.value}`,
  async () => {
    if (!rawSlug.value || rawSlug.value.includes('/')) {
      return null;
    }
    try {
      const res = await portalFetch<{ success: boolean; data: CmsPagePayload }>(
        `/api/portal/pages/${encodeURIComponent(rawSlug.value)}`,
      );
      return res?.data || null;
    } catch {
      return null;
    }
  },
);

if (import.meta.server && !cmsPage.value) {
  const event = useRequestEvent();
  if (event) {
    setResponseStatus(event, 404);
  }
}

useHead({
  title: computed(() =>
    cmsPage.value
      ? cmsPage.value.meta_title ||
        `${cmsPage.value.title} - ${company.value?.name || 'Job Portal'}`
      : `Page Not Found - ${company.value?.name || 'Job Portal'}`,
  ),
});
</script>
