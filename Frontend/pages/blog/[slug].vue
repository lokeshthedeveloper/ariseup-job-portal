<template>
  <NuxtLayout name="theme">
    <div class="py-14 bg-slate-50 min-h-[65vh]">
      <div class="container mx-auto px-4 max-w-4xl">
        <div class="mb-6">
          <NuxtLink to="/blog" class="text-sm font-semibold text-primary-600 hover:underline">
            ← Back to All Articles
          </NuxtLink>
        </div>

        <div
          v-if="pending"
          class="bg-white rounded-2xl border border-slate-200 p-8 animate-pulse space-y-4"
        >
          <div class="h-8 bg-slate-200 rounded w-3/4"></div>
          <div class="h-64 bg-slate-200 rounded-xl"></div>
          <div class="h-4 bg-slate-200 rounded w-full"></div>
          <div class="h-4 bg-slate-200 rounded w-5/6"></div>
        </div>

        <article
          v-else-if="post"
          class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden"
        >
          <img
            v-if="post.featured_image"
            :src="post.featured_image"
            :alt="post.title"
            class="w-full max-h-96 object-cover"
          />
          <div class="p-8 md:p-10 space-y-6">
            <div class="space-y-3 border-b border-slate-100 pb-6">
              <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500">
                <span
                  v-if="post.category"
                  class="px-3 py-1 rounded-full bg-primary-50 text-primary-700 font-semibold"
                >
                  {{ post.category }}
                </span>
                <span>By {{ post.author_name }}</span>
                <span v-if="post.published_at"
                  >• {{ new Date(post.published_at).toLocaleDateString() }}</span
                >
              </div>
              <h1 class="text-3xl md:text-4xl font-extrabold text-slate-900">{{ post.title }}</h1>
              <p v-if="post.excerpt" class="text-base text-slate-600 leading-relaxed">
                {{ post.excerpt }}
              </p>
            </div>

            <div class="text-slate-700 leading-relaxed whitespace-pre-line">
              {{ post.content }}
            </div>

            <div
              v-if="post.tags && post.tags.length > 0"
              class="pt-6 border-t border-slate-100 flex flex-wrap gap-2"
            >
              <span
                v-for="tag in post.tags"
                :key="tag"
                class="px-3 py-1 rounded-full bg-slate-100 text-slate-700 text-xs font-medium"
              >
                #{{ tag }}
              </span>
            </div>
          </div>
        </article>

        <div v-else class="bg-white rounded-2xl border border-slate-200 p-10 text-center space-y-4">
          <h1 class="text-2xl font-bold text-slate-900">Article Not Found</h1>
          <p class="text-sm text-slate-600">
            This post may have been unpublished or is unavailable.
          </p>
          <NuxtLink
            to="/blog"
            class="inline-block px-5 py-2.5 bg-primary-600 text-white rounded-xl text-sm font-semibold"
          >
            View All Articles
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
