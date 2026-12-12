<template>
  <header
    class="bg-white text-slate-900 border-b-4 border-primary-500 z-50 shadow-sm"
    :class="{ 'sticky top-0': isStickyHeader }"
    v-if="isVisible"
    :style="containerStyle"
  >
    <nav class="container mx-auto px-4 py-4">
      <div class="flex items-center justify-between gap-4">
        <PortalLogo
          :heading-text="headingText"
          badge-class="w-11 h-11 bg-primary-500 border-4 border-secondary-500 rounded-none flex items-center justify-center shadow-[3px_3px_0px_0px_rgba(var(--color-secondary-500),1)] shrink-0"
          title-class="text-2xl font-black uppercase tracking-wider text-slate-900 hover:text-primary-600 transition"
        />

        <div
          class="hidden lg:flex items-center space-x-6 font-black uppercase tracking-wide text-slate-700 text-xs"
        >
          <NuxtLink
            v-for="item in primaryNavLinks"
            :key="item.to"
            :to="item.to"
            class="hover:text-primary-600 transition"
          >
            {{ item.label }}
          </NuxtLink>
        </div>

        <div class="hidden lg:flex items-center">
          <PortalAuthControls
            variant="bold"
            :button-text="buttonText"
            :secondary-button-text="secondaryButtonText"
            :button-style="buttonStyle"
          />
        </div>

        <button
          @click="toggleMenu"
          class="lg:hidden text-slate-900 hover:text-primary-600"
          aria-label="Toggle Menu"
        >
          <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path
              v-if="!isMenuOpen"
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="3"
              d="M4 6h16M4 12h16M4 18h16"
            />
            <path
              v-else
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="3"
              d="M6 18L18 6M6 6l12 12"
            />
          </svg>
        </button>
      </div>

      <PortalMobileMenu
        v-if="isMenuOpen"
        class="lg:hidden"
        variant="bold"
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
    bg_color: '#ffffff',
    heading_color: '#0f172a',
    button_bg_color: '#0f172a',
    button_text_color: '#ffffff',
  });

const { primaryNavLinks, isStickyHeader } = usePortalNavigation();
const isMenuOpen = ref(false);
const toggleMenu = () => {
  isMenuOpen.value = !isMenuOpen.value;
};
</script>
