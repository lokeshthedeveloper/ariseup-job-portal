<template>
  <header
    v-if="isVisible"
    class="z-50 transition-all"
    :class="[surfaceClass, stickyClass, frameClass]"
    :style="containerStyle"
  >
    <div :class="[containerClass, getHeaderPaddingClass(headerHeight)]">
      <div class="flex items-center justify-between gap-4">
        <div :class="logoAlignment === 'center' ? 'lg:order-2' : ''">
          <PortalLogo
            :heading-text="headingText"
            :logo-size="logoSize"
            :title-style="headingStyle"
            badge-class="bg-primary-50 text-primary-600 rounded-full border border-primary-100 flex items-center justify-center shrink-0"
            :title-class="
              headerSurfaceDark
                ? 'tracking-tight text-white hover:text-primary-300 transition'
                : 'tracking-tight text-slate-800 hover:text-primary-600 transition'
            "
          />
        </div>

        <nav
          class="hidden lg:flex items-center flex-1"
          :class="[logoAlignment === 'center' ? 'lg:order-1 lg:flex-none' : '', navAlignClass]"
        >
          <div
            class="inline-flex items-center gap-1 rounded-full p-1 border"
            :class="
              headerSurfaceDark ? 'bg-white/10 border-white/15' : 'bg-slate-50/90 border-slate-100'
            "
          >
            <NuxtLink
              v-for="item in primaryNavLinks"
              :key="item.to"
              :to="item.to"
              class="px-3.5 py-1.5 rounded-full text-sm font-medium transition"
              :class="
                headerSurfaceDark
                  ? 'text-white/85 hover:bg-white/20 hover:text-white'
                  : 'text-slate-600 hover:bg-white hover:text-primary-600 hover:shadow-2xs'
              "
              :style="linkStyle"
            >
              {{ item.label }}
            </NuxtLink>
          </div>
        </nav>

        <div class="hidden lg:flex items-center lg:order-3">
          <PortalAuthControls
            :variant="headerSurfaceDark ? 'dark' : 'light'"
            :dark-surface="headerSurfaceDark"
            :button-text="buttonText"
            :secondary-button-text="secondaryButtonText"
            :button-variant="buttonStyleVariant || 'pill'"
            :button-style="buttonStyle"
          />
        </div>

        <button
          type="button"
          class="lg:hidden p-2 rounded-full cursor-pointer"
          :class="
            headerSurfaceDark
              ? 'bg-white/10 text-white hover:bg-white/20'
              : 'bg-slate-50 text-slate-600 hover:bg-primary-50'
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
  heading_text: 'Company Portal',
  button_text: 'Join Free',
  secondary_button_text: 'Sign In',
});

const { primaryNavLinks } = usePortalNavigation();
const isMenuOpen = ref(false);

const surfaceClass = computed(() => {
  if (isTransparentHeader.value) {
    return headerSurfaceDark.value ? 'text-white' : 'text-slate-800';
  }
  return headerSurfaceDark.value
    ? 'bg-slate-950 text-white'
    : 'bg-white/95 backdrop-blur-xs text-slate-800';
});

const stickyClass = computed(() => (isStickyEnabled.value ? 'sticky top-0' : 'relative'));

const frameClass = computed(() => {
  if (borderShadow.value === 'none') {
    return isDirectHeroOverlay.value && isHeaderScrolled.value ? 'shadow-sm' : '';
  }
  if (isDirectHeroOverlay.value) {
    const tone = headerSurfaceDark.value
      ? 'border-b border-white/10'
      : 'border-b border-slate-900/5';
    return isHeaderScrolled.value ? `${tone} shadow-sm` : tone;
  }
  if (isTransparentHeader.value) {
    const borderTone = headerSurfaceDark.value
      ? 'border-b border-white/15'
      : 'border-b border-slate-900/10';
    return borderShadow.value === 'shadow' ? `${borderTone} shadow-sm` : borderTone;
  }
  if (borderShadow.value === 'shadow') return 'shadow-sm border-b border-slate-100';
  return 'border-b border-slate-100';
});

const navAlignClass = computed(() => {
  if (navPosition.value === 'left') return 'justify-start';
  if (navPosition.value === 'right') return 'justify-end';
  return 'justify-center';
});
</script>
