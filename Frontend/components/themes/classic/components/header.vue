<template>
  <header
    class="bg-white shadow-sm border-b border-gray-200 z-50 font-serif"
    :class="{ 'sticky top-0': isStickyHeader }"
    v-if="isVisible"
    :style="containerStyle"
  >
    <nav class="container mx-auto px-6 py-4">
      <div class="flex items-center justify-between gap-4">
        <PortalLogo
          :heading-text="headingText"
          badge-class="w-10 h-10 bg-primary-900 rounded-full flex items-center justify-center shadow-inner shrink-0"
          title-class="text-2xl font-bold tracking-tight text-primary-900 hover:text-primary-700 transition"
        />

        <div
          class="hidden lg:flex items-center space-x-6 font-sans font-medium text-gray-600 text-sm"
        >
          <NuxtLink
            v-for="item in primaryNavLinks"
            :key="item.to"
            :to="item.to"
            class="hover:text-primary-900 transition"
          >
            {{ item.label }}
          </NuxtLink>
        </div>

        <div class="hidden lg:flex items-center font-sans">
          <PortalAuthControls
            variant="classic"
            :button-text="buttonText"
            :secondary-button-text="secondaryButtonText"
            :button-style="buttonStyle"
          />
        </div>

        <button
          @click="toggleMenu"
          class="lg:hidden text-gray-600 hover:text-primary-900"
          aria-label="Toggle Menu"
        >
          <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path
              v-if="!isMenuOpen"
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              d="M4 6h16M4 12h16M4 18h16"
            />
            <path
              v-else
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              d="M6 18L18 6M6 6l12 12"
            />
          </svg>
        </button>
      </div>

      <PortalMobileMenu
        v-if="isMenuOpen"
        class="lg:hidden font-sans"
        variant="classic"
        :button-text="buttonText"
        :secondary-button-text="secondaryButtonText"
        @close="isMenuOpen = false"
      />
    </nav>
  </header>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { useComponentSettings } from '~/composables/useComponentSettings';

const { isVisible, headingText, buttonText, containerStyle, buttonStyle, secondaryButtonText } =
  useComponentSettings('header', {
    heading_text: 'Company Portal',
    button_text: 'Get Started',
    secondary_button_text: 'Login',
    bg_color: '#fafaf9',
    heading_color: '#1c1917',
    button_bg_color: '#b45309',
    button_text_color: '#ffffff',
  });

const { primaryNavLinks, isStickyHeader } = usePortalNavigation();
const isMenuOpen = ref(false);
const toggleMenu = () => {
  isMenuOpen.value = !isMenuOpen.value;
};
</script>
