<template>
  <section
    v-if="isVisible && (showTrustStrip || showCategoriesGrid)"
    class="bg-slate-50 border-b border-slate-300 text-slate-900"
  >
    <TrustPartnersStrip
      v-if="showTrustStrip"
      theme-slug="corporate-theme"
      :dark-strip="true"
      :container-class="containerClass"
    />

    <div
      v-if="showCategoriesGrid"
      :class="[getHeroPaddingClass(sectionHeight), sectionFrameClass]"
      :style="containerStyle"
    >
      <div :class="containerClass">
        <BrowseCategoriesGrid
          theme-slug="corporate-theme"
          default-heading="Browse by department"
          default-subheading="Authorized openings structured across business units."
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
