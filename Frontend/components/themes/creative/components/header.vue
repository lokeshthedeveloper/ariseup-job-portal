<template>
  <header
    class="bg-white shadow-md z-50 border-b border-purple-100"
    :class="{ 'sticky top-0': isStickyHeader }"
    v-if="isVisible"
    :style="containerStyle"
  >
    <div class="container mx-auto px-4">
      <div class="flex items-center justify-between h-20 gap-4">
        <PortalLogo
          :heading-text="headingText"
          badge-class="w-10 h-10 bg-gradient-to-br from-primary-600 to-secondary-500 rounded-2xl flex items-center justify-center shrink-0"
          title-class="text-2xl font-extrabold text-primary-700 hover:text-primary-600 transition"
        />

        <nav class="hidden md:flex items-center space-x-6">
          <NuxtLink
            v-for="item in primaryNavLinks"
            :key="item.to"
            :to="item.to"
            class="text-gray-700 hover:text-primary-600 font-medium transition-colors duration-200 text-sm"
          >
            {{ item.label }}
          </NuxtLink>
        </nav>

        <div class="hidden md:flex items-center">
          <PortalAuthControls
            variant="light"
            :button-text="buttonText"
            :secondary-button-text="secondaryButtonText"
            :button-style="buttonStyle"
          />
        </div>

        <button
          @click="toggleMenu"
          class="md:hidden p-2 text-gray-700 hover:text-primary-600"
          aria-label="Toggle Menu"
        >
          <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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
        class="md:hidden"
        variant="light"
        :button-text="buttonText"
        :secondary-button-text="secondaryButtonText"
        @close="isMenuOpen = false"
      />
    </div>
  </header>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { useComponentSettings } from '~/composables/useComponentSettings';

const { isVisible, headingText, buttonText, containerStyle, buttonStyle, secondaryButtonText } =
  useComponentSettings('header', {
    heading_text: 'Company Portal',
    button_text: 'Sign Up',
    secondary_button_text: 'Login',
    bg_color: '#ffffff',
    heading_color: '#581c87',
    button_bg_color: '#7c3aed',
    button_text_color: '#ffffff',
  });

const { primaryNavLinks, isStickyHeader } = usePortalNavigation();
const isMenuOpen = ref(false);
const toggleMenu = () => {
  isMenuOpen.value = !isMenuOpen.value;
};
</script>
