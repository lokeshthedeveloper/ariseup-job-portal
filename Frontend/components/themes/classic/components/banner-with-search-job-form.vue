<template>
  <section
    v-if="isVisible && (showTrustStrip || showCategoriesGrid)"
    class="bg-stone-50 border-b border-stone-200 text-stone-900 relative overflow-hidden"
    :class="sectionFrameClass"
    :style="containerStyle"
  >
    <SectionMediaSlot
      v-if="sectionImageUrl"
      variant="backdrop"
      :src="sectionImageUrl"
      :size="sectionImageSize"
    />
    <TrustPartnersStrip
      v-if="showTrustStrip"
      class="relative z-10"
      theme-slug="classic"
      :dark-strip="true"
      :container-class="containerClass"
    />

    <div
      v-if="showCategoriesGrid"
      class="relative z-10"
      :class="getHeroPaddingClass(sectionHeight)"
    >
      <div :class="containerClass">
        <BrowseCategoriesGrid
          theme-slug="classic"
          default-heading="Browse by discipline"
          default-subheading="Organized across traditional and modern practice areas."
          :heading-text="headingText"
          :subheading-text="subheadingText"
          :heading-style="headingStyle"
          :subheading-style="subheadingStyle"
          :card-style="cardStyle"
          :card-surface-style="cardSurfaceStyle"
          :card-frame-class="cardFrameClass"
          :highlight-first-card="false"
          :text-alignment="headerTextAlignment"
        />
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import SectionMediaSlot from '~/components/website/shared/SectionMediaSlot.vue';
import BrowseCategoriesGrid from '~/components/website/shared/BrowseCategoriesGrid.vue';
import TrustPartnersStrip from '~/components/website/shared/TrustPartnersStrip.vue';
import { getHeroPaddingClass } from '~/utils/themeTokens';

const {
  isVisible,
  headingText,
  subheadingText,
  containerStyle,
  containerClass,
  sectionFrameClass,
  headingStyle,
  subheadingStyle,
  cardStyle,
  sectionHeight,
  showCategoriesGrid,
  showTrustStrip,
  headerTextAlignment,
  sectionImageUrl,
  sectionImageSize,
  cardSurfaceStyle,
  cardFrameClass,
} = useComponentSettings('banner-with-search-job-form', {});
</script>
