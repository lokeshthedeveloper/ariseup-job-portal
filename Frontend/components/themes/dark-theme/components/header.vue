<template>
  <header
    class="bg-slate-900 text-slate-100 shadow-2xl border-b border-slate-800 z-50"
    :class="{ 'sticky top-0': isStickyHeader }"
    v-if="isVisible"
    :style="containerStyle"
  >
    <nav class="container mx-auto px-4 py-4">
      <div class="flex items-center justify-between gap-4">
        <PortalLogo
          :heading-text="headingText"
          badge-class="w-10 h-10 bg-gradient-to-br from-primary-500 to-secondary-600 rounded-lg flex items-center justify-center shadow-lg shrink-0"
          title-class="text-xl sm:text-2xl font-bold text-white hover:text-primary-400 transition"
        />

        <div class="hidden md:flex items-center space-x-6">
          <NuxtLink
            v-for="item in primaryNavLinks"
            :key="item.to"
            :to="item.to"
            class="text-slate-300 hover:text-primary-400 font-medium transition text-sm"
          >
            {{ item.label }}
          </NuxtLink>
        </div>

        <div class="hidden md:flex items-center">
          <PortalAuthControls
            variant="dark"
            :button-text="buttonText"
            :secondary-button-text="secondaryButtonText"
            :button-style="buttonStyle"
          />
        </div>

        <button
          @click="toggleMenu"
          class="md:hidden text-slate-300 hover:text-primary-400"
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
        variant="dark"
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
    bg_color: '#0f172a',
    heading_color: '#ffffff',
    button_bg_color: '#4f46e5',
    button_text_color: '#ffffff',
  });

const { primaryNavLinks, isStickyHeader } = usePortalNavigation();
const isMenuOpen = ref(false);
const toggleMenu = () => {
  isMenuOpen.value = !isMenuOpen.value;
};
</script>
