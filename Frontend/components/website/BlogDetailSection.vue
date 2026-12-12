<template>
  <section
    :class="[
      profile.pageBgClass,
      spacingClass,
      profile.fontClass,
      sectionFrameClass,
      'min-h-[65vh]',
    ]"
    :style="containerStyle"
  >
    <div :class="containerClass">
      <div class="mb-6 flex items-center justify-between gap-4">
        <ThemeBreadcrumb
          :theme-slug="themeSlug"
          :items="[
            { label: 'Home', to: '/' },
            { label: 'Blog', to: '/blog' },
            { label: post?.title || 'Article' },
          ]"
        />
        <NuxtLink
          to="/blog"
          class="text-sm font-semibold text-primary-600 hover:underline shrink-0"
        >
          &larr; All Articles
        </NuxtLink>
      </div>

      <div v-if="pending" class="p-8 animate-pulse space-y-4" :class="cardClass">
        <div class="h-8 bg-current opacity-15 rounded w-3/4" />
        <div class="h-64 bg-current opacity-10 rounded-xl" />
        <div class="h-4 bg-current opacity-10 rounded w-full" />
      </div>

      <article v-else-if="post" class="overflow-hidden" :class="cardClass">
        <img
          v-if="post.featured_image"
          :src="post.featured_image"
          :alt="post.title"
          class="w-full max-h-96 object-cover"
        />
        <div class="p-8 md:p-10 space-y-6">
          <div class="space-y-3 border-b pb-6" :class="profile.dividerClass">
            <div class="flex flex-wrap items-center gap-3 text-xs" :class="profile.mutedTextClass">
              <span
                v-if="post.category"
                class="px-3 py-1 font-semibold"
                :class="profile.badgeClass"
              >
                {{ post.category }}
              </span>
              <span>By {{ post.author_name }}</span>
              <span v-if="post.published_at">
                &bull; {{ new Date(post.published_at).toLocaleDateString() }}
              </span>
            </div>
            <h1 class="text-3xl md:text-4xl" :class="profile.headingClass" :style="headingStyle">
              {{ post.title }}
            </h1>
            <p
              v-if="post.excerpt"
              class="text-base leading-relaxed"
              :class="profile.mutedTextClass"
            >
              {{ post.excerpt }}
            </p>
          </div>

          <div class="leading-relaxed whitespace-pre-line text-base" :class="profile.bodyTextClass">
            {{ post.content }}
          </div>

          <div
            v-if="post.tags && post.tags.length > 0"
            class="pt-6 border-t flex flex-wrap gap-2"
            :class="profile.dividerClass"
          >
            <span
              v-for="tag in post.tags"
              :key="tag"
              class="px-3 py-1 text-xs font-medium"
              :class="profile.badgeClass"
            >
              #{{ tag }}
            </span>
          </div>
        </div>
      </article>

      <ThemeEmptyState
        v-else
        :theme-slug="themeSlug"
        title="Article Not Found"
        description="This post may have been unpublished or is unavailable."
        action-label="View All Articles"
        action-to="/blog"
      />
    </div>
  </section>
</template>

<script setup lang="ts">
import ThemeBreadcrumb from './shared/ThemeBreadcrumb.vue';
import ThemeEmptyState from './shared/ThemeEmptyState.vue';

defineProps<{
  post: any;
  pending: boolean;
}>();

const {
  containerStyle,
  headingStyle,
  themeSlug,
  profile,
  cardClass,
  containerClass,
  sectionFrameClass,
  spacingClass,
} = useResolvedSectionTheme('blog-section');
</script>
