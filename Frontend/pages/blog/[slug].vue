<template>
  <NuxtLayout name="theme">
    <BlogDetailSection :post="post" :pending="pending" />
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { setResponseStatus } from 'h3';
import BlogDetailSection from '~/components/website/BlogDetailSection.vue';
import { getCurrentHostname, portalFetch } from '~/utils/api';

const route = useRoute();
const { company } = useThemeConfig();

definePageMeta({
  layout: false,
});

interface BlogPostDetail {
  id: number;
  title: string;
  slug: string;
  category: string | null;
  tags: string[];
  excerpt: string | null;
  content: string | null;
  author_name: string;
  featured_image: string | null;
  meta_title: string | null;
  meta_description: string | null;
  published_at: string | null;
}

const slug = computed(() => String(route.params.slug || ''));
const hostname = getCurrentHostname();

const { data: post, pending } = await useAsyncData<BlogPostDetail | null>(
  () => `portal-blog-${hostname}-${slug.value}`,
  async () => {
    try {
      const res = await portalFetch<{ success: boolean; data: BlogPostDetail }>(
        `/api/portal/blogs/${encodeURIComponent(slug.value)}`,
      );
      return res?.data || null;
    } catch {
      return null;
    }
  },
  { watch: [slug] },
);

if (import.meta.server && !post.value) {
  const event = useRequestEvent();
  if (event) {
    setResponseStatus(event, 404);
  }
}

useHead({
  title: computed(() =>
    post.value
      ? post.value.meta_title || `${post.value.title} - ${company.value?.name || 'Job Portal'}`
      : `Article Not Found - ${company.value?.name || 'Job Portal'}`,
  ),
  meta: [
    {
      name: 'description',
      content: computed(() => post.value?.meta_description || post.value?.excerpt || ''),
    },
  ],
});
</script>
