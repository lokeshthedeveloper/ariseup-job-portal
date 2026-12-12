<template>
  <NuxtLayout name="theme">
    <div class="py-14 bg-slate-50 min-h-[60vh]">
      <div class="container mx-auto px-4 max-w-4xl">
        <div
          v-if="pending"
          class="bg-white p-8 rounded-2xl border border-slate-200 animate-pulse space-y-4"
        >
          <div class="h-8 bg-slate-200 rounded w-1/2"></div>
          <div class="h-4 bg-slate-200 rounded w-full"></div>
          <div class="h-4 bg-slate-200 rounded w-5/6"></div>
        </div>

        <article
          v-else-if="cmsPage"
          class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden"
        >
          <img
            v-if="cmsPage.featured_image"
            :src="cmsPage.featured_image"
            :alt="cmsPage.title"
            class="w-full max-h-96 object-cover"
          />
          <div class="p-8 md:p-10 space-y-6">
            <header class="border-b border-slate-100 pb-6">
              <h1 class="text-3xl md:text-4xl font-extrabold text-slate-900">
                {{ cmsPage.title }}
              </h1>
              <p v-if="cmsPage.updated_at" class="text-xs text-slate-400 mt-2">
                Last updated {{ new Date(cmsPage.updated_at).toLocaleDateString() }}
              </p>
            </header>
            <div class="text-slate-700 leading-relaxed whitespace-pre-line">
              {{ cmsPage.content }}
            </div>
          </div>
        </article>

        <div
          v-else
          class="bg-white p-10 rounded-2xl border border-slate-200 shadow-sm text-center space-y-4"
        >
          <p class="text-2xl font-extrabold text-primary-600">404</p>
          <h1 class="text-2xl font-bold text-slate-900">Page Not Found</h1>
          <p class="text-slate-600">The requested page does not exist or has been unpublished.</p>
          <div class="pt-2">
            <NuxtLink
              to="/"
              class="inline-block px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-xl text-sm transition"
            >
              Return Home
            </NuxtLink>
          </div>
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

interface CmsPagePayload {
  id: number;
  title: string;
  slug: string;
  content: string | null;
  featured_image: string | null;
  meta_title: string | null;
  meta_description: string | null;
  updated_at?: string | null;
}

const slug = computed(() => String(route.params.slug || ''));
const hostname = getCurrentHostname();

const { data: cmsPage, pending } = await useAsyncData<CmsPagePayload | null>(
  () => `cms-page-${hostname}-${slug.value}`,
  async () => {
    try {
      const res = await portalFetch<{ success: boolean; data: CmsPagePayload }>(
        `/api/portal/pages/${encodeURIComponent(slug.value)}`,
      );
      return res?.data || null;
    } catch {
      return null;
    }
  },
  { watch: [slug] },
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
  meta: [
    {
      name: 'description',
      content: computed(() => cmsPage.value?.meta_description || ''),
    },
  ],
});
</script>
