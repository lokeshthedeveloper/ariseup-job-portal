<template>
  <NuxtLayout name="theme">
    <PortalWorkspaceShell narrow>
      <template #default="{ profile, cardClass }">
        <div v-if="pending" class="p-8 animate-pulse space-y-4" :class="cardClass">
          <div class="h-8 bg-current opacity-15 rounded w-1/2" />
          <div class="h-4 bg-current opacity-10 rounded w-full" />
          <div class="h-4 bg-current opacity-10 rounded w-5/6" />
        </div>

        <article v-else-if="cmsPage" class="overflow-hidden" :class="cardClass">
          <img
            v-if="cmsPage.featured_image"
            :src="cmsPage.featured_image"
            :alt="cmsPage.title"
            class="w-full max-h-96 object-cover"
          />
          <div class="p-8 md:p-10 space-y-6">
            <header class="border-b pb-6" :class="profile.dividerClass">
              <h1 class="text-3xl md:text-4xl" :class="profile.headingClass">
                {{ cmsPage.title }}
              </h1>
              <p v-if="cmsPage.updated_at" class="text-xs mt-2" :class="profile.mutedTextClass">
                Last updated {{ new Date(cmsPage.updated_at).toLocaleDateString() }}
              </p>
            </header>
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
          title="Page Not Found"
          description="The requested page does not exist or has been unpublished."
          action-label="Return Home"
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

const { data: cmsResult, pending } = await useAsyncData<{ page: CmsPagePayload | null }>(
  () => `cms-page-${hostname}-${slug.value}`,
  async () => {
    try {
      const res = await portalFetch<{ success: boolean; data: CmsPagePayload }>(
        `/api/portal/pages/${encodeURIComponent(slug.value)}`,
      );
      return { page: res?.data || null };
    } catch {
      return { page: null };
    }
  },
  { watch: [slug] },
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
