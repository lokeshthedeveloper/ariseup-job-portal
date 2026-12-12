<template>
  <header
    class="bg-white shadow z-50"
    :class="{ 'sticky top-0': isStickyHeader }"
    v-if="isVisible"
    :style="containerStyle"
  >
    <!-- Top Info Bar -->
    <div class="bg-gray-50 border-b border-gray-200">
      <div class="container mx-auto px-4">
        <div class="flex flex-wrap justify-between items-center py-2 text-xs text-gray-600 gap-2">
          <div class="flex flex-wrap items-center gap-4">
            <span v-if="companyEmail">{{ companyEmail }}</span>
            <a
              v-if="companyWebsite"
              :href="
                companyWebsite.startsWith('http') ? companyWebsite : `https://${companyWebsite}`
              "
              target="_blank"
              rel="noopener"
              class="hover:text-primary-600"
            >
              {{ companyWebsite }}
            </a>
          </div>
          <div class="flex items-center gap-4">
            <template v-if="activeSession.isLoggedIn">
              <NuxtLink
                :to="activeSession.dashboardPath"
                class="font-medium text-primary-600 hover:text-primary-700"
              >
                {{ activeSession.name }} Dashboard
              </NuxtLink>
              <button
                type="button"
                @click="handleLogout"
                class="text-red-600 hover:text-red-700 font-medium"
              >
                Log Out
              </button>
            </template>
            <template v-else>
              <NuxtLink to="/employee/login" class="hover:text-gray-900">{{
                secondaryButtonText || 'Login'
              }}</NuxtLink>
              <NuxtLink to="/employee/register" class="hover:text-gray-900">{{
                buttonText || 'Register'
              }}</NuxtLink>
            </template>
          </div>
        </div>
      </div>
    </div>

    <!-- Main Navigation -->
    <div class="bg-white">
      <div class="container mx-auto px-4">
        <div class="flex items-center justify-between h-20 gap-4">
          <PortalLogo
            :heading-text="headingText"
            badge-class="w-11 h-11 bg-slate-800 rounded-md flex items-center justify-center shrink-0"
            title-class="text-2xl font-bold text-gray-900 hover:text-primary-700 transition"
          />

          <nav class="hidden lg:flex items-center space-x-6">
            <NuxtLink
              v-for="item in primaryNavLinks"
              :key="item.to"
              :to="item.to"
              class="text-gray-700 hover:text-primary-600 font-medium transition-colors duration-200 text-sm"
            >
              {{ item.label }}
            </NuxtLink>
          </nav>

          <div class="hidden lg:flex items-center">
            <PortalAuthControls
              variant="light"
              :button-text="buttonText"
              :secondary-button-text="secondaryButtonText"
              :button-style="buttonStyle"
            />
          </div>

          <button
            @click="toggleMenu"
            class="lg:hidden p-2 text-gray-700 hover:text-primary-600"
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
          class="lg:hidden"
          variant="light"
          :button-text="buttonText"
          :secondary-button-text="secondaryButtonText"
          @close="isMenuOpen = false"
        />
      </div>
    </div>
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

const {
  companyEmail,
  companyWebsite,
  primaryNavLinks,
  isStickyHeader,
  activeSession,
  handleLogout,
} = usePortalNavigation();

const isMenuOpen = ref(false);
const toggleMenu = () => {
  isMenuOpen.value = !isMenuOpen.value;
};
</script>
