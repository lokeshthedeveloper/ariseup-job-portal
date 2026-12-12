<template>
  <header
    v-if="isVisible"
    class="bg-stone-50 text-stone-900 z-50 transition-all"
    :class="[stickyClass, frameClass]"
    :style="containerStyle"
  >
    <div :class="[containerClass, getHeaderPaddingClass(headerHeight)]">
      <!-- Top Masthead Row -->
      <div
        class="flex items-center justify-between pb-3 lg:border-b border-stone-300"
        :class="logoAlignment === 'left' ? 'lg:justify-start' : 'lg:justify-center'"
      >
        <div>
          <PortalLogo
            :heading-text="headingText"
            :logo-size="logoSize"
            badge-class="bg-stone-900 text-stone-50 rounded-full flex items-center justify-center border-2 border-primary-700 shrink-0"
            title-class="font-serif tracking-tight text-stone-900 hover:text-primary-700 transition"
          />
        </div>

        <button
          type="button"
          class="lg:hidden p-2 rounded-md border border-stone-300 text-stone-800 cursor-pointer"
          aria-label="Toggle Menu"
          @click="isMenuOpen = !isMenuOpen"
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

      <!-- Second Desktop Row: Nav + Auth -->
      <div class="hidden lg:flex items-center justify-between gap-4 pt-3">
        <span class="text-[11px] font-sans uppercase tracking-[0.2em] text-stone-500">
          Career Folio
        </span>

        <nav class="flex items-center flex-wrap gap-7 font-serif" :class="navAlignClass">
          <NuxtLink
            v-for="item in primaryNavLinks"
            :key="item.to"
            :to="item.to"
            class="text-sm font-semibold text-stone-700 hover:text-primary-800 underline-offset-4 hover:underline transition"
            :style="linkStyle"
          >
            {{ item.label }}
          </NuxtLink>
        </nav>

        <div class="flex items-center">
          <PortalAuthControls
            variant="classic"
            :button-text="buttonText"
            :secondary-button-text="secondaryButtonText"
            :button-variant="buttonStyleVariant"
            :button-style="buttonStyle"
          />
        </div>
      </div>

      <PortalMobileMenu
        v-if="isMenuOpen"
        class="lg:hidden"
        variant="light"
        :button-text="buttonText"
        :secondary-button-text="secondaryButtonText"
        :mobile-menu-style="mobileMenuStyle"
        @close="isMenuOpen = false"
      />
    </div>
  </header>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';
import { getHeaderPaddingClass } from '~/utils/themeTokens';

const {
  settings,
  isVisible,
  headingText,
  buttonText,
  secondaryButtonText,
  containerStyle,
  containerClass,
  linkStyle,
  buttonStyle,
  logoAlignment,
  headerHeight,
  navPosition,
  buttonStyleVariant,
  borderShadow,
  mobileMenuStyle,
  logoSize,
} = useComponentSettings('header', {
  heading_text: 'Heritage Portal',
  button_text: 'Register',
  secondary_button_text: 'Sign In',
});

const { primaryNavLinks, isStickyHeader } = usePortalNavigation();
const isMenuOpen = ref(false);

const stickyClass = computed(() =>
  (settings.value?.sticky_header ?? isStickyHeader.value) ? 'sticky top-0' : 'relative',
);

const frameClass = computed(() => {
  if (borderShadow.value === 'none') return '';
  if (borderShadow.value === 'shadow') return 'border-b border-stone-300 shadow-sm';
  return 'border-b-2 border-double border-stone-300';
});

const navAlignClass = computed(() => {
  if (navPosition.value === 'left') return 'justify-start';
  if (navPosition.value === 'right') return 'justify-end';
  return 'justify-center';
});
</script>
