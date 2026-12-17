<template>
  <section
    v-if="isVisible"
    data-component="blog-section"
    :class="[
      profile.pageBgClass,
      spacingClass,
      profile.fontClass,
      sectionFrameClass,
      'min-h-[65vh]',
    ]"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-8']">
      <div class="space-y-2" :class="sectionHeaderAlignClass(true)">
        <span :class="profile.kickerClass">{{ company?.name || 'Career Insights' }}</span>
        <h1 class="text-4xl mt-1" :class="profile.headingClass" :style="headingStyle">
          {{ headingText || 'Career Insights & Blog' }}
        </h1>
        <p class="text-base" :class="profile.mutedTextClass" :style="subheadingStyle">
          {{
            subheadingText ||
            `Hiring guides, resume strategies, and career updates from ${company?.name || 'our team'}.`
          }}
        </p>
      </div>

      <ThemeEmptyState
        v-if="!blogsEnabled"
        :theme-slug="themeSlug"
        title="Blog module is unavailable"
        description="Articles and career updates are currently not enabled for this portal."
        action-label="Back to Home"
        action-to="/"
      />

      <template v-else>
        <div v-if="categories.length > 0" class="flex flex-wrap justify-center gap-2">
          <button
            type="button"
            class="px-4 py-1.5 text-xs font-semibold transition cursor-pointer"
            :class="!selectedCategory ? profile.primaryBtnClass : profile.outlineBtnClass"
            @click="selectCategory('')"
          >
            All Topics
          </button>
          <button
            v-for="cat in categories"
            :key="cat"
            type="button"
            class="px-4 py-1.5 text-xs font-semibold transition cursor-pointer"
            :class="selectedCategory === cat ? profile.primaryBtnClass : profile.outlineBtnClass"
            @click="selectCategory(cat)"
          >
            {{ cat }}
          </button>
        </div>

        <div v-if="pending" class="grid gap-6" :class="effectiveGridClass">
          <div v-for="i in 3" :key="i" class="p-6 animate-pulse space-y-3" :class="cardClass">
            <div class="h-40 bg-current opacity-15 rounded-xl" />
            <div class="h-5 bg-current opacity-15 rounded w-3/4" />
            <div class="h-4 bg-current opacity-10 rounded w-full" />
          </div>
        </div>

        <ThemeEmptyState
          v-else-if="posts.length === 0"
          :theme-slug="themeSlug"
          title="No published articles yet"
          description="Check back soon for new career guides and portal announcements."
        />

        <div v-else class="grid gap-6" :class="effectiveGridClass">
          <NuxtLink
            v-for="post in posts"
            :key="post.id"
            :to="`/blog/${post.slug}`"
            class="overflow-hidden flex flex-col justify-between group"
            :class="[cardClass, profile.cardHoverClass]"
            :style="cardSurfaceStyle"
          >
            <div>
              <div class="h-48 overflow-hidden bg-current/5">
                <img
                  v-if="post.featured_image"
                  :src="post.featured_image"
                  :alt="post.title"
                  class="w-full h-full object-cover group-hover:scale-105 transition duration-300"
                />
                <div
                  v-else
                  class="w-full h-full flex items-center justify-center font-bold text-xl"
                  :class="profile.badgeClass"
                >
                  {{ (post.category || 'Article').slice(0, 2).toUpperCase() }}
                </div>
              </div>
              <div class="p-6 space-y-3">
                <div
                  class="flex items-center justify-between text-xs"
                  :class="profile.mutedTextClass"
                >
                  <span
                    v-if="post.category"
                    class="px-2.5 py-0.5 font-semibold"
                    :class="profile.badgeClass"
                  >
                    {{ post.category }}
                  </span>
                  <span v-if="post.published_at">
                    {{ new Date(post.published_at).toLocaleDateString() }}
                  </span>
                </div>
                <h2
                  class="text-lg group-hover:text-primary-600 transition line-clamp-2"
                  :class="profile.headingClass"
                >
                  {{ post.title }}
                </h2>
                <p v-if="post.excerpt" class="text-sm line-clamp-3" :class="profile.bodyTextClass">
                  {{ post.excerpt }}
                </p>
              </div>
            </div>
            <div
              class="px-6 py-4 border-t flex items-center justify-between text-xs"
              :class="[profile.dividerClass, profile.mutedTextClass]"
            >
              <span>By {{ post.author_name }}</span>
              <span class="font-semibold text-primary-600">Read Article &rarr;</span>
            </div>
          </NuxtLink>
        </div>

        <ThemePagination
          :current-page="currentPage"
          :last-page="lastPage"
          :theme-slug="themeSlug"
          @change="goToPage"
        />
      </template>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';
import { usePermissions } from '~/composables/usePermissions';
import { getCurrentHostname, portalFetch } from '~/utils/api';
import ThemeEmptyState from './shared/ThemeEmptyState.vue';
import ThemePagination from './shared/ThemePagination.vue';

const { company, getPageMappingStyle } = useThemeConfig();
const { hasFeature } = usePermissions();

const {
  isVisible,
  headingText,
  subheadingText,
  containerStyle,
  headingStyle,
  subheadingStyle,
  themeSlug,
  profile,
  cardClass,
  cardSurfaceStyle,
  containerClass,
  sectionFrameClass,
  spacingClass,
  gridClass,
  layoutMode,
  sectionHeaderAlignClass,
} = useResolvedSectionTheme('blog-section', {
  heading_text: 'Career Insights & Blog',
  subheading_text: 'Hiring guides, resume strategies, and career updates.',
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

const effectiveGridClass = computed(() => {
  const mapped = getPageMappingStyle('blog_list');
  if (layoutMode.value === 'list' || mapped === 'list') return 'grid-cols-1';
  return gridClass.value;
});

const selectCategory = (category: string) => {
  selectedCategory.value = category;
  currentPage.value = 1;
};

const goToPage = (page: number) => {
  currentPage.value = page;
};
</script>
