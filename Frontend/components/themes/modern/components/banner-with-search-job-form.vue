<template>
  <section
    v-if="isVisible && (showTrustStrip || showCategoriesGrid)"
    class="bg-white border-b border-zinc-200/80 text-zinc-900"
  >
    <TrustPartnersStrip
      v-if="showTrustStrip"
      theme-slug="modern"
      :dark-strip="false"
      :container-class="containerClass"
    />

    <div
      v-if="showCategoriesGrid"
      :class="[getHeroPaddingClass(sectionHeight), sectionFrameClass]"
      :style="containerStyle"
    >
      <div :class="containerClass">
        <BrowseCategoriesGrid
          theme-slug="modern"
          default-heading="Browse by category"
          default-subheading="Find specialists and high-growth roles across departments."
          :heading-text="headingText"
          :subheading-text="subheadingText"
          :heading-style="headingStyle"
          :subheading-style="subheadingStyle"
          :card-style="cardStyle"
          :highlight-first-card="false"
          :text-alignment="headerTextAlignment"
        />
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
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
} = useComponentSettings('banner-with-search-job-form', {});
</script>
