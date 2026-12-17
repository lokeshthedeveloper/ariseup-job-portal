<template>
  <section
    :class="[sectionSurfaceClass, spacingClass, sectionFrameClass, 'min-h-[65vh]']"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-6']">
      <div class="flex items-center justify-between gap-4">
        <ThemeBreadcrumb
          :theme-slug="normalizedSlug"
          :items="[
            { label: 'Home', to: '/' },
            { label: 'Blog', to: '/blog' },
            { label: post?.title || 'Article' },
          ]"
        />
        <NuxtLink
          to="/blog"
          class="text-sm font-semibold shrink-0 transition"
          :class="
            normalizedSlug === 'bold'
              ? 'uppercase font-black text-slate-950 hover:underline'
              : 'text-primary-600 hover:underline'
          "
        >
          &larr; All Articles
        </NuxtLink>
      </div>

      <div v-if="pending" class="p-8 animate-pulse space-y-4" :class="cardClass">
        <div class="h-8 bg-current opacity-15 rounded w-3/4" />
        <div class="h-64 bg-current opacity-10 rounded-xl" />
        <div class="h-4 bg-current opacity-10 rounded w-full" />
      </div>

      <template v-else-if="post">
        <!-- MODERN THEME: 4/8 Split Meta Sidebar + Reading Column -->
        <div
          v-if="normalizedSlug === 'modern'"
          class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start"
        >
          <aside
            class="lg:col-span-4 rounded-2xl bg-zinc-50 border border-zinc-200 p-6 space-y-4 lg:sticky lg:top-24"
          >
            <span
              v-if="post.category"
              class="inline-block px-3 py-1 rounded-full bg-zinc-950 text-white text-xs font-bold"
            >
              {{ post.category }}
            </span>
            <h1 class="text-2xl font-extrabold text-zinc-950 leading-tight" :style="headingStyle">
              {{ post.title }}
            </h1>
            <p v-if="post.excerpt" class="text-sm text-zinc-600" :style="subheadingStyle">
              {{ post.excerpt }}
            </p>
            <div class="pt-4 border-t border-zinc-200 text-xs text-zinc-500 space-y-1">
              <p class="font-bold text-zinc-800">By {{ post.author_name }}</p>
              <p v-if="post.published_at">{{ formattedDate }}</p>
            </div>
            <div v-if="post.tags && post.tags.length > 0" class="flex flex-wrap gap-1.5 pt-2">
              <span
                v-for="tag in post.tags"
                :key="tag"
                class="px-2.5 py-1 rounded-full bg-white border border-zinc-200 text-xs text-zinc-700"
              >
                #{{ tag }}
              </span>
            </div>
          </aside>

          <article class="lg:col-span-8 space-y-6">
            <img
              v-if="post.featured_image"
              :src="post.featured_image"
              :alt="post.title"
              class="w-full max-h-96 object-cover rounded-2xl border border-zinc-200"
            />
            <div class="text-base leading-relaxed whitespace-pre-line text-zinc-800">
              {{ post.content }}
            </div>
          </article>
        </div>

        <!-- BOLD THEME: Bright Yellow Poster + Thick Black Frame -->
        <div v-else-if="normalizedSlug === 'bold'" class="space-y-6">
          <div
            class="bg-amber-300 border-4 border-slate-950 shadow-[8px_8px_0px_0px_rgba(15,23,42,1)] p-6 md:p-10 space-y-3"
          >
            <div class="flex flex-wrap items-center gap-3 text-xs font-black uppercase">
              <span v-if="post.category" class="px-2.5 py-0.5 bg-slate-950 text-amber-300">
                {{ post.category }}
              </span>
              <span>BY {{ post.author_name }}</span>
              <span v-if="post.published_at">// {{ formattedDate }}</span>
            </div>
            <h1
              class="text-3xl md:text-5xl font-black uppercase text-slate-950 leading-none"
              :style="headingStyle"
            >
              {{ post.title }}
            </h1>
          </div>

          <article
            class="bg-white border-4 border-slate-950 shadow-[8px_8px_0px_0px_rgba(15,23,42,1)] overflow-hidden"
          >
            <img
              v-if="post.featured_image"
              :src="post.featured_image"
              :alt="post.title"
              class="w-full max-h-96 object-cover border-b-4 border-slate-950"
            />
            <div class="p-6 md:p-10 space-y-6">
              <p v-if="post.excerpt" class="text-lg font-bold text-slate-800">{{ post.excerpt }}</p>
              <div class="text-base leading-relaxed whitespace-pre-line text-slate-800">
                {{ post.content }}
              </div>
              <div
                v-if="post.tags && post.tags.length > 0"
                class="pt-5 border-t-4 border-slate-950 flex flex-wrap gap-2"
              >
                <span
                  v-for="tag in post.tags"
                  :key="tag"
                  class="px-3 py-1 bg-slate-950 text-white text-xs font-black uppercase"
                >
                  #{{ tag }}
                </span>
              </div>
            </div>
          </article>
        </div>

        <!-- CREATIVE THEME: Gradient Header Card + Rounded Content Sheet -->
        <div v-else-if="normalizedSlug === 'creative'" class="space-y-6">
          <div
            class="rounded-[2rem] bg-gradient-to-br from-primary-600 via-secondary-600 to-slate-900 text-white p-8 md:p-12 shadow-xl space-y-3"
          >
            <div class="flex flex-wrap items-center gap-3 text-xs font-bold text-white/85">
              <span v-if="post.category" class="px-3 py-1 rounded-full bg-white/20 text-white">
                {{ post.category }}
              </span>
              <span>By {{ post.author_name }}</span>
              <span v-if="post.published_at">&bull; {{ formattedDate }}</span>
            </div>
            <h1 class="text-3xl md:text-5xl font-extrabold text-white" :style="headingStyle">
              {{ post.title }}
            </h1>
            <p v-if="post.excerpt" class="text-base text-white/85 max-w-3xl">
              {{ post.excerpt }}
            </p>
          </div>
          <article
            class="rounded-3xl bg-white border-2 border-primary-100 p-8 md:p-10 space-y-6 shadow-sm"
          >
            <img
              v-if="post.featured_image"
              :src="post.featured_image"
              :alt="post.title"
              class="w-full max-h-96 object-cover rounded-2xl"
            />
            <div class="leading-relaxed whitespace-pre-line text-base text-slate-700">
              {{ post.content }}
            </div>
          </article>
        </div>

        <!-- CLASSIC THEME: Centered Broadsheet Editorial Essay -->
        <article
          v-else-if="normalizedSlug === 'classic'"
          class="max-w-3xl mx-auto bg-white border border-stone-200 rounded-lg shadow-sm overflow-hidden"
        >
          <div class="p-8 md:p-12 text-center border-b-2 border-stone-200 space-y-3 bg-stone-50/40">
            <span
              v-if="post.category"
              class="text-xs font-sans uppercase tracking-[0.2em] text-primary-700 font-bold"
            >
              {{ post.category }}
            </span>
            <h1
              class="text-3xl md:text-4xl font-serif font-bold text-stone-900"
              :style="headingStyle"
            >
              {{ post.title }}
            </h1>
            <p class="text-xs font-serif italic text-stone-500">
              By {{ post.author_name }}
              <span v-if="post.published_at"> &bull; {{ formattedDate }}</span>
            </p>
          </div>
          <img
            v-if="post.featured_image"
            :src="post.featured_image"
            :alt="post.title"
            class="w-full max-h-96 object-cover"
          />
          <div class="p-8 md:p-12 space-y-6">
            <p v-if="post.excerpt" class="text-lg font-serif italic text-stone-700">
              {{ post.excerpt }}
            </p>
            <div class="leading-relaxed whitespace-pre-line text-base text-stone-800">
              {{ post.content }}
            </div>
          </div>
        </article>

        <!-- REMAINING 5 THEMES: Tailored Shell Frames -->
        <article
          v-else
          class="overflow-hidden"
          :class="[articleShellClass, cardFrameClass]"
          :style="cardSurfaceStyle"
        >
          <img
            v-if="post.featured_image"
            :src="post.featured_image"
            :alt="post.title"
            class="w-full max-h-96 object-cover"
          />
          <div class="p-8 md:p-10 space-y-6">
            <div class="space-y-3 border-b pb-6" :class="profile.dividerClass">
              <div
                class="flex flex-wrap items-center gap-3 text-xs"
                :class="profile.mutedTextClass"
              >
                <span
                  v-if="post.category"
                  class="px-3 py-1 font-semibold"
                  :class="profile.badgeClass"
                >
                  {{ post.category }}
                </span>
                <span>By {{ post.author_name }}</span>
                <span v-if="post.published_at">&bull; {{ formattedDate }}</span>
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

            <div
              class="leading-relaxed whitespace-pre-line text-base"
              :class="profile.bodyTextClass"
            >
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
      </template>

      <ThemeEmptyState
        v-else
        :theme-slug="normalizedSlug"
        title="Article Not Found"
        description="This post may have been unpublished or is unavailable."
        action-label="View All Articles"
        action-to="/blog"
      />
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { normalizeThemeSlug } from '~/utils/themeTokens';
import ThemeBreadcrumb from './shared/ThemeBreadcrumb.vue';
import ThemeEmptyState from './shared/ThemeEmptyState.vue';

const props = defineProps<{
  post: any;
  pending: boolean;
}>();

const {
  containerStyle,
  headingStyle,
  themeSlug,
  profile,
  cardClass,
  cardSurfaceStyle,
  cardFrameClass,
  containerClass,
  sectionFrameClass,
  spacingClass,
} = useResolvedSectionTheme('blog-section');

const normalizedSlug = computed(() => normalizeThemeSlug(themeSlug.value));

const formattedDate = computed(() => {
  if (!props.post?.published_at) return '';
  return String(props.post.published_at).slice(0, 10);
});

const sectionSurfaceClass = computed(() => {
  if (normalizedSlug.value === 'classic') return 'bg-stone-50 text-stone-900';
  if (normalizedSlug.value === 'light-theme') return 'bg-sky-50/30 text-slate-900';
  return profile.value.pageBgClass;
});

const articleShellClass = computed(() => {
  switch (normalizedSlug.value) {
    case 'dark-theme':
      return 'rounded-2xl bg-slate-900/90 border border-slate-800';
    case 'corporate-theme':
      return 'bg-white border border-slate-300 border-t-4 border-t-primary-700 rounded-none';
    case 'light-theme':
      return 'rounded-3xl bg-white border border-sky-100 shadow-sm max-w-4xl mx-auto';
    case 'professional':
      return 'rounded-r-xl bg-white border border-slate-200 border-l-4 border-l-primary-600 shadow-xs';
    default:
      return cardClass.value;
  }
});
</script>
