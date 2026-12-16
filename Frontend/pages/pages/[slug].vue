<template>
  <NuxtLayout name="theme">
    <section :class="[sectionSurfaceClass, 'py-12 md:py-16 min-h-[65vh]']">
      <div class="section-width-contained space-y-6">
        <div v-if="pending" class="p-8 animate-pulse space-y-4" :class="shellCardClass">
          <div class="h-8 bg-current opacity-15 rounded w-1/2" />
          <div class="h-4 bg-current opacity-10 rounded w-full" />
          <div class="h-4 bg-current opacity-10 rounded w-5/6" />
        </div>

        <article v-else-if="cmsPage" class="overflow-hidden" :class="shellCardClass">
          <div
            v-if="normalizedSlug === 'creative'"
            class="bg-gradient-to-br from-primary-600 via-secondary-600 to-slate-900 text-white p-8 md:p-10"
          >
            <h1 class="text-3xl md:text-4xl font-extrabold text-white">{{ cmsPage.title }}</h1>
            <p v-if="updatedLabel" class="text-xs text-white/80 mt-2">Updated {{ updatedLabel }}</p>
          </div>
          <div
            v-else-if="normalizedSlug === 'bold'"
            class="bg-amber-300 border-b-4 border-slate-950 p-6 md:p-8"
          >
            <h1 class="text-3xl md:text-5xl font-black uppercase text-slate-950">
              {{ cmsPage.title }}
            </h1>
            <p v-if="updatedLabel" class="text-xs font-black uppercase text-slate-800 mt-2">
              Updated {{ updatedLabel }}
            </p>
          </div>
          <div
            v-else-if="normalizedSlug === 'classic'"
            class="p-8 md:p-10 text-center border-b-2 border-stone-200 bg-stone-50/40"
          >
            <h1 class="text-3xl md:text-4xl font-serif font-bold text-stone-900">
              {{ cmsPage.title }}
            </h1>
            <p v-if="updatedLabel" class="text-xs font-serif italic text-stone-500 mt-2">
              Last updated {{ updatedLabel }}
            </p>
          </div>

          <img
            v-if="cmsPage.featured_image"
            :src="cmsPage.featured_image"
            :alt="cmsPage.title"
            class="w-full max-h-96 object-cover"
          />
          <div class="p-8 md:p-10 space-y-6">
            <header
              v-if="
                normalizedSlug !== 'creative' &&
                normalizedSlug !== 'bold' &&
                normalizedSlug !== 'classic'
              "
              class="border-b pb-6"
              :class="profile.dividerClass"
            >
              <h1 class="text-3xl md:text-4xl" :class="profile.headingClass">
                {{ cmsPage.title }}
              </h1>
              <p v-if="updatedLabel" class="text-xs mt-2" :class="profile.mutedTextClass">
                Last updated {{ updatedLabel }}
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

        <PortalPrivacyPolicyContent v-else-if="isPrivacySlug" />

        <ThemeEmptyState
          v-else
          :theme-slug="normalizedSlug"
          title="Page Not Found"
          description="The requested page does not exist or has been unpublished."
          action-label="Return Home"
          action-to="/"
        />
      </div>
    </section>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { setResponseStatus } from 'h3';
import PortalPrivacyPolicyContent from '~/components/portal/PortalPrivacyPolicyContent.vue';
import ThemeEmptyState from '~/components/website/shared/ThemeEmptyState.vue';
import { getCurrentHostname, portalFetch } from '~/utils/api';
import { getThemeProfile, normalizeThemeSlug } from '~/utils/themeTokens';

const route = useRoute();
const { company, themeSlug } = useThemeConfig();

const normalizedSlug = computed(() => normalizeThemeSlug(themeSlug.value));
const profile = computed(() => getThemeProfile(normalizedSlug.value));

const sectionSurfaceClass = computed(() => {
  if (normalizedSlug.value === 'classic') return 'bg-stone-50 text-stone-900';
  if (normalizedSlug.value === 'light-theme') return 'bg-sky-50/30 text-slate-900';
  return profile.value.pageBgClass;
});

const shellCardClass = computed(() => {
  switch (normalizedSlug.value) {
    case 'bold':
      return 'bg-white border-4 border-slate-950 shadow-[8px_8px_0px_0px_rgba(15,23,42,1)]';
    case 'classic':
      return 'bg-white border border-stone-200 rounded-lg shadow-sm';
    case 'corporate-theme':
      return 'bg-white border border-slate-300 border-t-4 border-t-primary-700 rounded-none';
    case 'creative':
      return 'rounded-[2rem] bg-white border-2 border-primary-100 shadow-sm';
    case 'light-theme':
      return 'rounded-3xl bg-white border border-sky-100 shadow-sm';
    case 'modern':
      return 'rounded-2xl bg-white border border-zinc-200 shadow-xs';
    case 'professional':
      return 'rounded-r-xl bg-white border border-slate-200 border-l-4 border-l-primary-600 shadow-xs';
    default:
      return profile.value.surfaceClass;
  }
});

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
const isPrivacySlug = computed(() =>
  ['privacy', 'privacy-policy'].includes(slug.value.toLowerCase()),
);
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
const updatedLabel = computed(() =>
  cmsPage.value?.updated_at ? String(cmsPage.value.updated_at).slice(0, 10) : '',
);

if (import.meta.server && !cmsPage.value && !isPrivacySlug.value) {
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
      : isPrivacySlug.value
        ? `Privacy Policy - ${company.value?.name || 'Job Portal'}`
        : `Page Not Found - ${company.value?.name || 'Job Portal'}`,
  ),
});
</script>
