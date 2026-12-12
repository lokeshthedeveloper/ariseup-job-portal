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
            :badge-class="
              headerSurfaceDark
                ? 'bg-primary-600 border-4 border-white rounded-none flex items-center justify-center shadow-[4px_4px_0px_0px_rgba(255,255,255,0.28)] shrink-0'
                : 'bg-primary-600 border-4 border-slate-950 rounded-none flex items-center justify-center shadow-[4px_4px_0px_0px_rgba(15,23,42,1)] shrink-0'
            "
            :title-class="
              headerSurfaceDark
                ? 'uppercase tracking-tight text-white hover:text-amber-300 transition'
                : 'uppercase tracking-tight text-slate-950 hover:text-primary-600 transition'
            "
          />
        </div>

        <nav
          class="hidden lg:flex items-center flex-wrap gap-5 flex-1"
          :class="[logoAlignment === 'center' ? 'lg:order-1 lg:flex-none' : '', navAlignClass]"
        >
          <NuxtLink
            v-for="item in primaryNavLinks"
            :key="item.to"
            :to="item.to"
            class="px-2 py-1 text-xs font-black uppercase tracking-widest transition"
            :class="
              headerSurfaceDark
                ? 'text-white hover:bg-white hover:text-slate-950'
                : 'text-slate-900 hover:bg-slate-950 hover:text-white'
            "
            :style="linkStyle"
          >
            {{ item.label }}
          </NuxtLink>
        </nav>

        <div class="hidden lg:flex items-center lg:order-3">
          <PortalAuthControls
            variant="bold"
            :dark-surface="headerSurfaceDark"
            :button-text="buttonText"
            :secondary-button-text="secondaryButtonText"
            :button-variant="buttonStyleVariant"
            :button-style="buttonStyle"
          />
        </div>

        <button
          type="button"
          class="lg:hidden p-2 border-4 border-slate-950 rounded-none bg-amber-300 text-slate-950 shadow-[3px_3px_0px_0px_rgba(15,23,42,1)] cursor-pointer"
          aria-label="Toggle Menu"
          @click="isMenuOpen = !isMenuOpen"
        >
          <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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
  heading_text: 'Bold Careers',
  button_text: 'Start Now',
  secondary_button_text: 'Login',
});

const { primaryNavLinks, isStickyHeader } = usePortalNavigation();
const isMenuOpen = ref(false);

const surfaceClass = computed(() => {
  if (isTransparentHeader.value) {
    return headerSurfaceDark.value ? 'text-white' : 'text-slate-950';
  }
  return headerSurfaceDark.value ? 'bg-slate-950 text-white' : 'bg-white text-slate-950';
});

const stickyClass = computed(() =>
  !isHeroMergedHeader.value && (settings.value?.sticky_header ?? isStickyHeader.value)
    ? 'sticky top-0'
    : 'relative',
);

const frameClass = computed(() => {
  if (borderShadow.value === 'none') return '';
  if (isHeroMergedHeader.value) {
    return headerSurfaceDark.value ? 'border-b border-white/15' : 'border-b border-slate-900/15';
  }
  if (isHeroMergedHeader.value) {
    return headerSurfaceDark.value
      ? 'border-b border-white/15'
      : 'border-b border-slate-900/15';
  }
  if (isTransparentHeader.value && headerSurfaceDark.value) {
    return borderShadow.value === 'shadow'
      ? 'border-b-4 border-white/25 shadow-xl'
      : 'border-b-4 border-white/25';
  }
  if (borderShadow.value === 'shadow') return 'border-b-4 border-slate-950 shadow-xl';
  return 'border-b-4 border-slate-950';
});

const navAlignClass = computed(() => {
  if (navPosition.value === 'left') return 'justify-start';
  if (navPosition.value === 'right') return 'justify-end';
  return 'justify-center';
});
</script>
