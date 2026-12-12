<template>
  <NuxtLayout name="theme">
    <div class="py-14 bg-slate-50 min-h-[65vh]">
      <div class="container mx-auto px-4 max-w-6xl space-y-8">
        <div class="text-center max-w-2xl mx-auto space-y-2">
          <h1 class="text-4xl font-extrabold text-slate-900">Career Insights & Blog</h1>
          <p class="text-slate-600">
            Hiring guides, resume strategies, and career updates from
            {{ company?.name || 'our team' }}.
          </p>
        </div>

        <div
          v-if="!blogsEnabled"
          class="bg-white rounded-2xl border border-slate-200 p-10 text-center space-y-4"
        >
          <h2 class="text-xl font-bold text-slate-900">Blog module is unavailable</h2>
          <p class="text-sm text-slate-600">
            Articles and career updates are currently not enabled for this portal.
          </p>
          <NuxtLink
            to="/"
            class="inline-block px-5 py-2.5 bg-primary-600 text-white rounded-xl text-sm font-semibold"
          >
            Back to Home
          </NuxtLink>
        </div>

        <template v-else>
          <div v-if="categories.length > 0" class="flex flex-wrap justify-center gap-2">
            <button
              type="button"
              @click="selectCategory('')"
              class="px-4 py-1.5 rounded-full text-sm font-medium border transition cursor-pointer"
              :class="
                !selectedCategory
                  ? 'bg-primary-600 text-white border-primary-600'
                  : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-100'
              "
            >
              All Topics
            </button>
            <button
              v-for="cat in categories"
              :key="cat"
              type="button"
              @click="selectCategory(cat)"
              class="px-4 py-1.5 rounded-full text-sm font-medium border transition cursor-pointer"
              :class="
                selectedCategory === cat
                  ? 'bg-primary-600 text-white border-primary-600'
                  : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-100'
              "
            >
              {{ cat }}
            </button>
          </div>

          <div v-if="pending" class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div
              v-for="i in 3"
              :key="i"
              class="bg-white rounded-2xl border border-slate-200 p-6 animate-pulse space-y-3"
            >
              <div class="h-40 bg-slate-200 rounded-xl"></div>
              <div class="h-5 bg-slate-200 rounded w-3/4"></div>
              <div class="h-4 bg-slate-200 rounded w-full"></div>
            </div>
          </div>

          <div
            v-else-if="posts.length === 0"
            class="bg-white rounded-2xl border border-slate-200 p-12 text-center space-y-3"
          >
            <h2 class="text-xl font-bold text-slate-900">No published articles yet</h2>
            <p class="text-sm text-slate-600">
              Check back soon for new career guides and portal announcements.
            </p>
          </div>

          <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <NuxtLink
              v-for="post in posts"
              :key="post.id"
              :to="`/blog/${post.slug}`"
              class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs hover:shadow-md transition flex flex-col justify-between group"
            >
              <div>
                <div class="h-48 bg-slate-100 overflow-hidden">
                  <img
                    v-if="post.featured_image"
                    :src="post.featured_image"
                    :alt="post.title"
                    class="w-full h-full object-cover group-hover:scale-105 transition duration-300"
                  />
                  <div
                    v-else
                    class="w-full h-full flex items-center justify-center bg-primary-50 text-primary-600 font-bold text-xl"
                  >
                    {{ (post.category || 'Article').slice(0, 2).toUpperCase() }}
                  </div>
                </div>
                <div class="p-6 space-y-3">
                  <div class="flex items-center justify-between text-xs text-slate-500">
                    <span
                      v-if="post.category"
                      class="px-2.5 py-0.5 rounded-full bg-primary-50 text-primary-700 font-semibold"
                    >
                      {{ post.category }}
                    </span>
                    <span v-if="post.published_at">
                      {{ new Date(post.published_at).toLocaleDateString() }}
                    </span>
                  </div>
                  <h2
                    class="text-lg font-bold text-slate-900 group-hover:text-primary-600 transition line-clamp-2"
                  >
                    {{ post.title }}
                  </h2>
                  <p v-if="post.excerpt" class="text-sm text-slate-600 line-clamp-3">
                    {{ post.excerpt }}
                  </p>
                </div>
              </div>
              <div
                class="px-6 py-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500"
              >
                <span>By {{ post.author_name }}</span>
                <span class="font-semibold text-primary-600">Read Article →</span>
              </div>
            </NuxtLink>
          </div>

          <div v-if="lastPage > 1" class="flex justify-center gap-2 pt-4">
            <button
              type="button"
              :disabled="currentPage <= 1"
              @click="goToPage(currentPage - 1)"
              class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-sm font-medium text-slate-700 disabled:opacity-50 cursor-pointer"
            >
              Previous
            </button>
            <span class="px-4 py-2 text-sm text-slate-600"
              >Page {{ currentPage }} of {{ lastPage }}</span
            >
            <button
              type="button"
              :disabled="currentPage >= lastPage"
              @click="goToPage(currentPage + 1)"
              class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-sm font-medium text-slate-700 disabled:opacity-50 cursor-pointer"
            >
              Next
            </button>
          </div>
        </template>
      </div>
    </div>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';
import { usePermissions } from '~/composables/usePermissions';
import { getCurrentHostname, portalFetch } from '~/utils/api';

const { company } = useThemeConfig();
const { hasFeature } = usePermissions();

definePageMeta({
  layout: false,
});

interface BlogPostSummary {
  id: number;
  title: string;
  slug: string;
  category: string | null;
  tags: string[];
  excerpt: string | null;
  author_name: string;
  featured_image: string | null;
  published_at: string | null;
}

interface PaginatedBlogs {
  data: BlogPostSummary[];
  current_page: number;
  last_page: number;
}

const blogsEnabled = computed(() => hasFeature('blogs'));
const selectedCategory = ref('');
const currentPage = ref(1);
const hostname = getCurrentHostname();

const { data: blogPayload, pending } = await useAsyncData<PaginatedBlogs | null>(
  () => `portal-blogs-${hostname}-${selectedCategory.value}-${currentPage.value}`,
  async () => {
    if (!blogsEnabled.value) return null;
    try {
      const res = await portalFetch<{ success: boolean; data: PaginatedBlogs }>(
        '/api/portal/blogs',
        {
          query: {
            ...(selectedCategory.value ? { category: selectedCategory.value } : {}),
            page: currentPage.value,
            per_page: 9,
          },
        },
      );
      return res?.data || null;
    } catch {
      return null;
    }
  },
  { watch: [selectedCategory, currentPage, blogsEnabled] },
);

const posts = computed(() => blogPayload.value?.data || []);
const lastPage = computed(() => blogPayload.value?.last_page || 1);
const categories = computed(() => {
  const set = new Set<string>();
  for (const post of posts.value) {
    if (post.category) set.add(post.category);
  }
  return Array.from(set);
});

const selectCategory = (category: string) => {
  selectedCategory.value = category;
  currentPage.value = 1;
};

const goToPage = (page: number) => {
  currentPage.value = page;
};

useHead({
  title: computed(() => `Blog - ${company.value?.name || 'Job Portal'}`),
});
</script>
