<template>
  <header
    v-if="isVisible"
    class="z-50 transition-all"
    :class="[surfaceClass, stickyClass, frameClass]"
    :style="containerStyle"
  >
    <!-- Enterprise Top Utility Bar -->
    <div
      class="border-b"
      :class="
        isDirectHeroOverlay
          ? headerSurfaceDark
            ? 'bg-black/25 text-slate-200 border-white/10'
            : 'bg-slate-900/85 text-slate-200 border-slate-800/40'
          : 'bg-slate-900 text-slate-200 border-slate-800'
      "
    >
      <div
        :class="[
          containerClass,
          'py-1.5 flex items-center justify-between text-[11px] font-semibold tracking-wider uppercase',
        ]"
      >
        <span class="truncate">
          {{ companyName }} Enterprise Careers
          <template v-if="companyEmail"> &middot; {{ companyEmail }}</template>
        </span>
        <div class="hidden sm:flex items-center gap-4">
          <NuxtLink to="/jobs" class="hover:text-white transition">Open Positions</NuxtLink>
          <NuxtLink to="/employer/login" class="hover:text-white transition"
            >Employer Desk</NuxtLink
          >
          <NuxtLink to="/contact" class="hover:text-white transition">Support</NuxtLink>
        </div>
      </div>
    </div>

    <div :class="[containerClass, getHeaderPaddingClass(headerHeight)]">
      <div class="flex items-center justify-between gap-6">
        <div :class="logoAlignment === 'center' ? 'lg:order-2' : ''">
          <PortalLogo
            :heading-text="headingText"
            :logo-size="logoSize"
            :title-style="headingStyle"
            badge-class="bg-primary-700 rounded-xs flex items-center justify-center shrink-0"
            :title-class="
              headerSurfaceDark
                ? 'uppercase tracking-wide text-white hover:text-primary-300 transition'
                : 'uppercase tracking-wide text-slate-950 hover:text-primary-700 transition'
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
            class="text-xs font-bold uppercase tracking-wider border-b-2 border-transparent py-1 transition"
            :class="
              headerSurfaceDark
                ? 'text-slate-200 hover:text-white hover:border-white'
                : 'text-slate-700 hover:text-primary-700 hover:border-primary-700'
            "
            :style="linkStyle"
          >
            {{ item.label }}
          </NuxtLink>
        </nav>

        <div class="hidden lg:flex items-center lg:order-3">
          <PortalAuthControls
            :variant="headerSurfaceDark ? 'dark' : 'light'"
            :dark-surface="headerSurfaceDark"
            :button-text="buttonText"
            :secondary-button-text="secondaryButtonText"
            :button-variant="buttonStyleVariant || 'sharp'"
            :button-style="buttonStyle"
          />
        </div>

        <button
          type="button"
          class="lg:hidden p-2 border rounded-xs cursor-pointer"
          :class="
            headerSurfaceDark ? 'border-white/25 text-white' : 'border-slate-300 text-slate-800'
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
  heading_text: 'Corporate Portal',
  button_text: 'Apply Now',
  secondary_button_text: 'Sign In',
});

const { companyName, companyEmail, primaryNavLinks } = usePortalNavigation();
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
      : 'border-b border-slate-900/10';
    return isHeaderScrolled.value ? `${tone} shadow-md` : tone;
  }
  if (isTransparentHeader.value) {
    const borderTone = headerSurfaceDark.value
      ? 'border-b border-white/15'
      : 'border-b border-slate-900/15';
    return borderShadow.value === 'shadow' ? `${borderTone} shadow-md` : borderTone;
  }
  if (borderShadow.value === 'shadow') return 'border-b border-slate-300 shadow-md';
  return 'border-b-2 border-slate-300';
});

const navAlignClass = computed(() => {
  if (navPosition.value === 'left') return 'justify-start';
  if (navPosition.value === 'right') return 'justify-end';
  return 'justify-center';
});
</script>
