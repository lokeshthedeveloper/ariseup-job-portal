<template>
  <NuxtLayout name="theme">
    <div class="py-16 bg-slate-50 min-h-[60vh]">
      <div class="container mx-auto px-4 max-w-4xl space-y-8">
        <div class="text-center space-y-3">
          <h1 class="text-4xl font-extrabold text-slate-900">
            {{ cmsPage?.title || `About ${company?.name || 'Our Portal'}` }}
          </h1>
          <p v-if="cmsPage?.meta_description" class="text-lg text-slate-600 max-w-2xl mx-auto">
            {{ cmsPage.meta_description }}
          </p>
          <p v-else class="text-lg text-slate-600 max-w-2xl mx-auto">
            Connecting ambitious candidates with trusted employers and hiring teams.
          </p>
        </div>

        <div class="bg-white p-8 rounded-2xl border border-slate-200 shadow-sm space-y-6">
          <img
            v-if="cmsPage?.featured_image"
            :src="cmsPage.featured_image"
            :alt="cmsPage.title"
            class="w-full max-h-80 object-cover rounded-xl"
          />

          <div v-if="pending" class="space-y-3 animate-pulse">
            <div class="h-4 bg-slate-200 rounded w-3/4"></div>
            <div class="h-4 bg-slate-200 rounded w-full"></div>
            <div class="h-4 bg-slate-200 rounded w-5/6"></div>
          </div>

          <div
            v-else-if="cmsPage?.content"
            class="text-slate-700 leading-relaxed whitespace-pre-line"
          >
            {{ cmsPage.content }}
          </div>

          <div v-else class="space-y-4">
            <h2 class="text-2xl font-bold text-slate-800">Our Mission</h2>
            <p class="text-slate-600 leading-relaxed">
              {{
                company?.description ||
                `${company?.name || 'Our recruitment portal'} provides a transparent, efficient hiring workspace built for job seekers, recruiters, and consultancy partners.`
              }}
            </p>
          </div>

          <div class="pt-6 border-t border-slate-100 flex flex-wrap gap-3">
            <NuxtLink
              to="/jobs"
              class="px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-xl text-sm transition"
            >
              Browse Open Jobs
            </NuxtLink>
            <NuxtLink
              to="/contact"
              class="px-5 py-2.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 font-semibold rounded-xl text-sm transition"
            >
              Contact Our Team
            </NuxtLink>
          </div>
        </div>
      </div>
    </div>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { getCurrentHostname, portalFetch } from '~/utils/api';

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
}

const hostname = getCurrentHostname();
const { data: cmsPage, pending } = await useAsyncData<CmsPagePayload | null>(
  `portal-page-about-${hostname}`,
  async () => {
    try {
      const res = await portalFetch<{ success: boolean; data: CmsPagePayload }>(
        '/api/portal/pages/about',
      );
      return res?.data || null;
    } catch {
      return null;
    }
  },
);

useHead({
  title: computed(
    () => cmsPage.value?.meta_title || `About Us - ${company.value?.name || 'Job Portal'}`,
  ),
  meta: [
    {
      name: 'description',
      content: computed(
        () =>
          cmsPage.value?.meta_description ||
          `Learn more about ${company.value?.name || 'our job portal'}.`,
      ),
    },
  ],
});
</script>
