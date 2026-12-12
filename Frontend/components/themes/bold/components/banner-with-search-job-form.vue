<template>
  <section
    v-if="isVisible && (showTrustStrip || showCategoriesGrid)"
    class="bg-amber-50/40 border-b-4 border-slate-950 text-slate-950"
  >
    <TrustPartnersStrip
      v-if="showTrustStrip"
      theme-slug="bold"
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
          theme-slug="bold"
          default-heading="Browse by specialty"
          default-subheading="Pick your discipline and inspect every live role."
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
