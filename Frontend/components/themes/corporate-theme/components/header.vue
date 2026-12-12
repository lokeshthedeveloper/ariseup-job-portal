<template>
  <header
    v-if="isVisible"
    class="bg-white text-slate-900 z-50 transition-all"
    :class="[stickyClass, frameClass]"
    :style="containerStyle"
  >
    <!-- Enterprise Top Utility Bar -->
    <div class="bg-slate-900 text-slate-200 border-b border-slate-800">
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
            badge-class="bg-primary-700 rounded-xs flex items-center justify-center shrink-0"
            title-class="uppercase tracking-wide text-slate-950 hover:text-primary-700 transition"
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
            class="text-xs font-bold uppercase tracking-wider text-slate-700 hover:text-primary-700 border-b-2 border-transparent hover:border-primary-700 py-1 transition"
            :style="linkStyle"
          >
            {{ item.label }}
          </NuxtLink>
        </nav>

        <div class="hidden lg:flex items-center lg:order-3">
          <PortalAuthControls
            variant="light"
            :button-text="buttonText"
            :secondary-button-text="secondaryButtonText"
            :button-variant="buttonStyleVariant || 'sharp'"
            :button-style="buttonStyle"
          />
        </div>

        <button
          type="button"
          class="lg:hidden p-2 border border-slate-300 rounded-xs text-slate-800 cursor-pointer"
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
  heading_text: 'Corporate Portal',
  button_text: 'Apply Now',
  secondary_button_text: 'Sign In',
});

const { companyName, companyEmail, primaryNavLinks, isStickyHeader } = usePortalNavigation();
const isMenuOpen = ref(false);

const stickyClass = computed(() =>
  (settings.value?.sticky_header ?? isStickyHeader.value) ? 'sticky top-0' : 'relative',
);

const frameClass = computed(() => {
  if (borderShadow.value === 'none') return '';
  if (borderShadow.value === 'shadow') return 'border-b border-slate-300 shadow-md';
  return 'border-b-2 border-slate-300';
});

const navAlignClass = computed(() => {
  if (navPosition.value === 'left') return 'justify-start';
  if (navPosition.value === 'right') return 'justify-end';
  return 'justify-center';
});
</script>
