<template>
  <NuxtLayout name="theme">
    <PortalWorkspaceShell narrow>
      <template #default="{ profile, cardClass }">
        <article v-if="cmsPage" class="overflow-hidden" :class="cardClass">
          <img
            v-if="cmsPage.featured_image"
            :src="cmsPage.featured_image"
            :alt="cmsPage.title"
            class="w-full max-h-96 object-cover"
          />
          <div class="p-8 space-y-5">
            <h1 class="text-3xl" :class="profile.headingClass">{{ cmsPage.title }}</h1>
            <div
              class="leading-relaxed whitespace-pre-line text-base"
              :class="profile.bodyTextClass"
            >
              {{ cmsPage.content }}
            </div>
          </div>
        </article>

        <ThemeEmptyState
          v-else
          title="404 - Page Not Found"
          :description="`The page /${rawSlug} could not be found on ${company?.name || 'this portal'}.`"
          action-label="Back to Home"
          action-to="/"
        />
      </template>
    </PortalWorkspaceShell>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { setResponseStatus } from 'h3';
import PortalWorkspaceShell from '~/components/website/PortalWorkspaceShell.vue';
import ThemeEmptyState from '~/components/website/shared/ThemeEmptyState.vue';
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
const { data: cmsResult } = await useAsyncData<{ page: CmsPagePayload | null }>(
  `fallback-cms-${hostname}-${rawSlug.value}`,
  async () => {
    if (!rawSlug.value || rawSlug.value.includes('/')) {
      return { page: null };
    }
    try {
      const res = await portalFetch<{ success: boolean; data: CmsPagePayload }>(
        `/api/portal/pages/${encodeURIComponent(rawSlug.value)}`,
      );
      return { page: res?.data || null };
    } catch {
      return { page: null };
    }
  },
);

const cmsPage = computed(() => cmsResult.value?.page || null);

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
