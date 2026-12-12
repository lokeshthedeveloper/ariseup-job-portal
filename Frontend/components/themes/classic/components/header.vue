<template>
  <header
    v-if="isVisible"
    class="z-50 transition-all"
    :class="[surfaceClass, stickyClass, frameClass]"
    :style="containerStyle"
  >
    <div :class="[containerClass, getHeaderPaddingClass(headerHeight)]">
      <!-- Top Masthead Row -->
      <div
        class="flex items-center justify-between pb-3 lg:border-b"
        :class="[
          logoAlignment === 'left' ? 'lg:justify-start' : 'lg:justify-center',
          headerSurfaceDark ? 'border-white/20' : 'border-stone-300',
        ]"
      >
        <div>
          <PortalLogo
            :heading-text="headingText"
            :logo-size="logoSize"
            :title-style="headingStyle"
            :badge-class="
              headerSurfaceDark
                ? 'bg-white/15 text-stone-50 rounded-full flex items-center justify-center border-2 border-primary-300 shrink-0'
                : 'bg-stone-900 text-stone-50 rounded-full flex items-center justify-center border-2 border-primary-700 shrink-0'
            "
            :title-class="
              headerSurfaceDark
                ? 'font-serif tracking-tight text-white hover:text-primary-200 transition'
                : 'font-serif tracking-tight text-stone-900 hover:text-primary-700 transition'
            "
          />
        </div>

        <button
          type="button"
          class="lg:hidden p-2 rounded-md border cursor-pointer"
          :class="
            headerSurfaceDark ? 'border-white/25 text-white' : 'border-stone-300 text-stone-800'
          "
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
        <span
          class="text-[11px] font-sans uppercase tracking-[0.2em]"
          :class="headerSurfaceDark ? 'text-stone-300' : 'text-stone-500'"
        >
          Career Folio
        </span>

        <nav class="flex items-center flex-wrap gap-7 font-serif" :class="navAlignClass">
          <NuxtLink
            v-for="item in primaryNavLinks"
            :key="item.to"
            :to="item.to"
            class="text-sm font-semibold underline-offset-4 hover:underline transition"
            :class="
              headerSurfaceDark
                ? 'text-stone-100 hover:text-white'
                : 'text-stone-700 hover:text-primary-800'
            "
            :style="linkStyle"
          >
            {{ item.label }}
          </NuxtLink>
        </nav>

        <div class="flex items-center">
          <PortalAuthControls
            variant="classic"
            :dark-surface="headerSurfaceDark"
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
        :variant="headerSurfaceDark ? 'dark' : 'light'"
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
  headingStyle,
  linkStyle,
  buttonStyle,
  logoAlignment,
  headerHeight,
  navPosition,
  buttonStyleVariant,
  borderShadow,
  mobileMenuStyle,
  logoSize,
  isTransparentHeader,
  isHeroMergedHeader,
  headerSurfaceDark,
} = useComponentSettings('header', {
  heading_text: 'Heritage Portal',
  button_text: 'Register',
  secondary_button_text: 'Sign In',
});

const { primaryNavLinks, isStickyHeader } = usePortalNavigation();
const isMenuOpen = ref(false);

const surfaceClass = computed(() => {
  if (isTransparentHeader.value) {
    return headerSurfaceDark.value ? 'text-stone-100' : 'text-stone-900';
  }
  return headerSurfaceDark.value ? 'bg-stone-950 text-stone-100' : 'bg-stone-50 text-stone-900';
});

const stickyClass = computed(() =>
  !isHeroMergedHeader.value && (settings.value?.sticky_header ?? isStickyHeader.value)
    ? 'sticky top-0'
    : 'relative',
);

const frameClass = computed(() => {
  if (borderShadow.value === 'none') return '';
  if (isHeroMergedHeader.value) {
    return headerSurfaceDark.value ? 'border-b border-white/10' : 'border-b border-stone-900/10';
  }
  if (isTransparentHeader.value && headerSurfaceDark.value) {
    if (borderShadow.value === 'shadow') return 'border-b border-white/20 shadow-sm';
    return 'border-b-2 border-double border-white/25';
  }
  if (borderShadow.value === 'shadow') return 'border-b border-stone-300 shadow-sm';
  return 'border-b-2 border-double border-stone-300';
});

const navAlignClass = computed(() => {
  if (navPosition.value === 'left') return 'justify-start';
  if (navPosition.value === 'right') return 'justify-end';
  return 'justify-center';
});
</script>
