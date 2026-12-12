<template>
  <header
    v-if="isVisible"
    class="bg-white/80 backdrop-blur-lg text-zinc-900 z-50 transition-all"
    :class="[stickyClass, frameClass]"
    :style="containerStyle"
  >
    <div :class="[containerClass, getHeaderPaddingClass(headerHeight)]">
      <div class="flex items-center justify-between gap-4">
        <div :class="logoAlignment === 'center' ? 'lg:order-2' : ''">
          <PortalLogo
            :heading-text="headingText"
            :logo-size="logoSize"
            badge-class="bg-zinc-950 text-white flex items-center justify-center shadow-sm shrink-0"
            title-class="tracking-tight text-zinc-950 hover:text-primary-600 transition"
          />
        </div>

        <nav
          class="hidden lg:flex items-center flex-1"
          :class="[logoAlignment === 'center' ? 'lg:order-1 lg:flex-none' : '', navAlignClass]"
        >
          <div class="inline-flex items-center gap-1 bg-zinc-100/90 p-1 rounded-full">
            <NuxtLink
              v-for="item in primaryNavLinks"
              :key="item.to"
              :to="item.to"
              class="px-3.5 py-1.5 rounded-full text-xs font-semibold text-zinc-600 hover:bg-white hover:text-zinc-950 hover:shadow-2xs transition"
              :style="linkStyle"
            >
              {{ item.label }}
            </NuxtLink>
          </div>
        </nav>

        <div class="hidden lg:flex items-center gap-3 lg:order-3">
          <PortalAuthControls
            variant="light"
            :button-text="buttonText"
            :secondary-button-text="secondaryButtonText"
            :button-variant="buttonStyleVariant || 'pill'"
            :button-style="buttonStyle"
          />
        </div>

        <button
          type="button"
          class="lg:hidden p-2 rounded-xl bg-zinc-100 text-zinc-800 cursor-pointer"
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
  heading_text: 'Modern Talent',
  button_text: 'Sign Up',
  secondary_button_text: 'Login',
});

const { primaryNavLinks, isStickyHeader } = usePortalNavigation();
const isMenuOpen = ref(false);

const stickyClass = computed(() =>
  (settings.value?.sticky_header ?? isStickyHeader.value) ? 'sticky top-0' : 'relative',
);

const frameClass = computed(() => {
  if (borderShadow.value === 'none') return '';
  if (borderShadow.value === 'shadow')
    return 'border-b border-zinc-200/80 shadow-lg shadow-zinc-200/30';
  return 'border-b border-zinc-200/80';
});

const navAlignClass = computed(() => {
  if (navPosition.value === 'left') return 'justify-start';
  if (navPosition.value === 'right') return 'justify-end';
  return 'justify-center';
});
</script>
