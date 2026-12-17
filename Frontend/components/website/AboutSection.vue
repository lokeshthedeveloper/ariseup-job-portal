<template>
  <section
    v-if="isVisible"
    data-component="about-section"
    :class="[
      profile.pageBgClass,
      spacingClass,
      profile.fontClass,
      sectionFrameClass,
      'min-h-[60vh]',
    ]"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-8']">
      <div class="space-y-2" :class="sectionHeaderAlignClass(true)">
        <span :class="profile.kickerClass">{{ company?.name || 'About Us' }}</span>
        <h1 class="text-4xl mt-1" :class="profile.headingClass" :style="headingStyle">
          {{ cmsPage?.title || headingText || `About ${company?.name || 'Our Portal'}` }}
        </h1>
        <p class="text-base md:text-lg" :class="profile.mutedTextClass" :style="subheadingStyle">
          {{
            cmsPage?.meta_description ||
            subheadingText ||
            'Connecting ambitious candidates with trusted employers and hiring teams.'
          }}
        </p>
      </div>

      <div class="p-8 space-y-6" :class="cardClass" :style="cardSurfaceStyle">
        <div
          class="grid gap-8 items-start"
          :class="
            effectiveAboutImage && (mediaPosition === 'left' || mediaPosition === 'right')
              ? 'grid-cols-1 lg:grid-cols-12'
              : 'grid-cols-1'
          "
        >
          <img
            v-if="effectiveAboutImage && mediaPosition !== 'none'"
            :src="effectiveAboutImage"
            :alt="cmsPage?.title || company?.name || 'About image'"
            class="rounded-xl border border-black/10"
            :class="[
              getSectionImageClass(sectionImageSize, 'media'),
              mediaPosition === 'left' || mediaPosition === 'right' ? 'lg:col-span-5' : '',
              mediaPosition === 'right' ? 'lg:order-2' : '',
            ]"
          />

          <div
            :class="[
              effectiveAboutImage && (mediaPosition === 'left' || mediaPosition === 'right')
                ? 'lg:col-span-7'
                : '',
            ]"
          >
            <div v-if="pending" class="space-y-3 animate-pulse">
              <div class="h-4 bg-current opacity-15 rounded w-3/4" />
              <div class="h-4 bg-current opacity-10 rounded w-full" />
              <div class="h-4 bg-current opacity-10 rounded w-5/6" />
            </div>

            <div
              v-else-if="cmsPage?.content"
              class="leading-relaxed whitespace-pre-line text-base"
              :class="profile.bodyTextClass"
            >
              {{ cmsPage.content }}
            </div>

            <div v-else class="space-y-4">
              <h2 class="text-2xl" :class="profile.headingClass">Our Mission</h2>
              <p class="leading-relaxed text-base" :class="profile.bodyTextClass">
                {{
                  company?.description ||
                  `${company?.name || 'Our recruitment portal'} provides a transparent, efficient hiring workspace built for job seekers, recruiters, and consultancy partners.`
                }}
              </p>
            </div>
          </div>
        </div>

        <div class="pt-6 border-t flex flex-wrap gap-3" :class="profile.dividerClass">
          <NuxtLink
            to="/jobs"
            class="px-5 py-2.5 text-sm"
            :class="buttonClass"
            :style="buttonStyle"
          >
            {{ buttonText || 'Browse Open Jobs' }}
          </NuxtLink>
          <NuxtLink to="/contact" class="px-5 py-2.5 text-sm" :class="profile.outlineBtnClass">
            Contact Our Team
          </NuxtLink>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { getCurrentHostname, portalFetch } from '~/utils/api';
import { getSectionImageClass } from '~/utils/themeTokens';

const { company } = useThemeConfig();

const {
  isVisible,
  headingText,
  subheadingText,
  buttonText,
  containerStyle,
  headingStyle,
  subheadingStyle,
  buttonStyle,
  sectionImageUrl,
  sectionImageSize,
  profile,
  cardClass,
  cardSurfaceStyle,
  buttonClass,
  containerClass,
  sectionFrameClass,
  spacingClass,
  mediaPosition,
  sectionHeaderAlignClass,
} = useResolvedSectionTheme('about-section', {
  heading_text: `About ${company.value?.name || 'Our Portal'}`,
  subheading_text: 'Connecting ambitious candidates with trusted employers and hiring teams.',
  button_text: 'Browse Open Jobs',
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
const emptyPage: CmsPagePayload = {
  id: 0,
  title: '',
  slug: 'about',
  content: null,
  featured_image: null,
  meta_title: null,
  meta_description: null,
};
const { data: cmsPage, pending } = await useAsyncData<CmsPagePayload>(
  `portal-page-about-${hostname}`,
  async () => {
    try {
      const res = await portalFetch<{ success: boolean; data: CmsPagePayload }>(
        '/api/portal/pages/about',
      );
      return res?.data || emptyPage;
    } catch {
      return emptyPage;
    }
  },
);

const effectiveAboutImage = computed(
  () => sectionImageUrl.value || cmsPage.value?.featured_image || '',
);
</script>
