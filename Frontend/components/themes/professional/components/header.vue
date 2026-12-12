<template>
  <header
    v-if="isVisible"
    class="border-t-4 border-t-primary-600 z-50 transition-all"
    :class="[surfaceClass, stickyClass, frameClass]"
    :style="containerStyle"
  >
    <div :class="[containerClass, getHeaderPaddingClass(headerHeight)]">
      <div class="flex items-center justify-between gap-6">
        <div :class="logoAlignment === 'center' ? 'lg:order-2' : ''">
          <PortalLogo
            :heading-text="headingText"
            :logo-size="logoSize"
            :title-style="headingStyle"
            badge-class="bg-slate-900 text-white flex items-center justify-center shrink-0"
            :title-class="
              headerSurfaceDark
                ? 'tracking-tight text-white hover:text-primary-300 transition'
                : 'tracking-tight text-slate-900 hover:text-primary-700 transition'
            "
          />
        </div>

        <nav
          class="hidden lg:flex items-center flex-wrap gap-6 flex-1"
          :class="[logoAlignment === 'center' ? 'lg:order-1 lg:flex-none' : '', navAlignClass]"
        >
          <NuxtLink
            v-for="item in primaryNavLinks"
            :key="item.to"
            :to="item.to"
            class="text-sm font-semibold transition"
            :class="
              headerSurfaceDark
                ? 'text-slate-200 hover:text-white'
                : 'text-slate-700 hover:text-primary-700'
            "
            :style="linkStyle"
          >
            {{ item.label }}
          </NuxtLink>
        </nav>

        <div
          class="hidden lg:flex items-center pl-4 border-l lg:order-3"
          :class="headerSurfaceDark ? 'border-white/20' : 'border-slate-200'"
        >
          <PortalAuthControls
            :variant="headerSurfaceDark ? 'dark' : 'light'"
            :dark-surface="headerSurfaceDark"
            :button-text="buttonText"
            :secondary-button-text="secondaryButtonText"
            :button-variant="buttonStyleVariant"
            :button-style="buttonStyle"
          />
        </div>

        <button
          type="button"
          class="lg:hidden p-2 rounded-lg border cursor-pointer"
          :class="
            headerSurfaceDark ? 'border-white/25 text-white' : 'border-slate-300 text-slate-700'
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
  isDirectHeroOverlay,
  isStickyEnabled,
  isHeaderScrolled,
  headerSurfaceDark,
} = useComponentSettings('header', {
  heading_text: 'Executive Portal',
  button_text: 'Sign Up',
  secondary_button_text: 'Login',
});

const { primaryNavLinks } = usePortalNavigation();
const isMenuOpen = ref(false);

const surfaceClass = computed(() => {
  if (isTransparentHeader.value) {
    return headerSurfaceDark.value ? 'text-white' : 'text-slate-900';
  }
  return headerSurfaceDark.value ? 'bg-slate-950 text-white' : 'bg-white text-slate-900';
});

const stickyClass = computed(() => (isStickyEnabled.value ? 'sticky top-0' : 'relative'));

const frameClass = computed(() => {
  if (borderShadow.value === 'none') {
    return isDirectHeroOverlay.value && isHeaderScrolled.value ? 'shadow-md' : '';
  }
  if (isDirectHeroOverlay.value) {
    const tone = headerSurfaceDark.value
      ? 'border-b border-white/10'
      : 'border-b border-slate-900/5';
    return isHeaderScrolled.value ? `${tone} shadow-md` : tone;
  }
  if (isTransparentHeader.value) {
    const borderTone = headerSurfaceDark.value
      ? 'border-b border-white/15'
      : 'border-b border-slate-900/10';
    return borderShadow.value === 'shadow' ? `${borderTone} shadow-sm` : borderTone;
  }
  if (borderShadow.value === 'border') return 'border-b border-slate-200';
  return 'border-b border-slate-200 shadow-sm';
});

const navAlignClass = computed(() => {
  if (navPosition.value === 'left') return 'justify-start';
  if (navPosition.value === 'right') return 'justify-end';
  return 'justify-center';
});
</script>
