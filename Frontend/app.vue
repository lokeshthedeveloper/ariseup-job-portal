<template>
  <div>
    <!-- Global Loader - Shows until theme config is loaded -->
    <div v-if="pending" class="fixed inset-0 z-[9999] flex items-center justify-center bg-gradient-to-br from-blue-50 via-white to-purple-50">
      <div class="text-center">
        <!-- Animated Logo/Spinner -->
        <div class="relative mb-8">
          <div class="w-24 h-24 mx-auto">
            <!-- Outer rotating ring -->
            <div class="absolute inset-0 border-4 border-blue-200 rounded-full animate-spin border-t-blue-600"></div>
            <!-- Inner pulsing circle -->
            <div class="absolute inset-3 bg-gradient-to-br from-blue-500 to-purple-600 rounded-full animate-pulse flex items-center justify-center">
              <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
              </svg>
            </div>
          </div>
        </div>

        <!-- Loading Text -->
        <h2 class="text-2xl font-bold text-gray-800 mb-2">Loading Your Experience</h2>
        <p class="text-gray-600 animate-pulse">Preparing your personalized job portal...</p>

        <!-- Progress Dots -->
        <div class="flex justify-center space-x-2 mt-6">
          <div class="w-3 h-3 bg-blue-600 rounded-full animate-bounce" style="animation-delay: 0ms"></div>
          <div class="w-3 h-3 bg-purple-600 rounded-full animate-bounce" style="animation-delay: 150ms"></div>
          <div class="w-3 h-3 bg-blue-600 rounded-full animate-bounce" style="animation-delay: 300ms"></div>
        </div>
      </div>
    </div>

    <!-- Error State -->
    <div v-else-if="error" class="fixed inset-0 z-[9999] flex items-center justify-center bg-gradient-to-br from-red-50 to-orange-50">
      <div class="text-center max-w-md mx-auto px-4">
        <div class="w-20 h-20 mx-auto mb-6 bg-red-100 rounded-full flex items-center justify-center">
          <svg class="w-10 h-10 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
          </svg>
        </div>
        <h2 class="text-2xl font-bold text-gray-800 mb-3">Configuration Error</h2>
        <p class="text-gray-600 mb-6">{{ error?.message || error }}</p>
      </div>
    </div>

    <!-- Main App Content - Only shows after theme is loaded -->
    <div v-else>
      <NuxtLayout>
        <NuxtPage />
      </NuxtLayout>
    </div>
  </div>
</template>

<script setup lang="ts">
import { useThemeStore } from "~/stores/theme";

// Helper functions for dynamic styles generation (fully decoupled from Pinia during SSR)
function hexToRgb(hex: string): [number, number, number] {
  if (!hex) return [37, 99, 235];
  hex = hex.trim().replace(/^#/, '');
  if (!/^[0-9a-fA-F]{3,8}$/.test(hex)) return [37, 99, 235];
  let r = 37, g = 99, b = 235;
  if (hex.length === 3) {
    r = parseInt(hex.charAt(0) + hex.charAt(0), 16);
    g = parseInt(hex.charAt(1) + hex.charAt(1), 16);
    b = parseInt(hex.charAt(2) + hex.charAt(2), 16);
  } else if (hex.length === 6 || hex.length === 8) {
    r = parseInt(hex.substring(0, 2), 16);
    g = parseInt(hex.substring(2, 4), 16);
    b = parseInt(hex.substring(4, 6), 16);
  }
  return [r, g, b];
}

function mixRgb(c1: [number, number, number], c2: [number, number, number], w: number): string {
  const r = Math.round(c1[0] * (1 - w) + c2[0] * w);
  const g = Math.round(c1[1] * (1 - w) + c2[1] * w);
  const b = Math.round(c1[2] * (1 - w) + c2[2] * w);
  return `${r}, ${g}, ${b}`;
}

function getPalette(hex: string): Record<string, string> {
  const base = hexToRgb(hex);
  const white: [number, number, number] = [255, 255, 255];
  const black: [number, number, number] = [0, 0, 0];
  return {
    '50': mixRgb(base, white, 0.95),
    '100': mixRgb(base, white, 0.9),
    '200': mixRgb(base, white, 0.7),
    '300': mixRgb(base, white, 0.5),
    '400': mixRgb(base, white, 0.3),
    '500': mixRgb(base, white, 0.1),
    '600': mixRgb(base, black, 0.0),
    '700': mixRgb(base, black, 0.2),
    '800': mixRgb(base, black, 0.4),
    '900': mixRgb(base, black, 0.6),
    '950': mixRgb(base, black, 0.7),
    'DEFAULT': mixRgb(base, black, 0.0),
  };
}

const themeStore = useThemeStore();
const themeConfig = useState<any>('themeConfig');

// Global app setup and style variables injection (must be before await to keep Vue SSR context)
useHead(() => {
  const config = themeConfig.value;
  const pColor = config?.company?.primary_color || '#2563eb';
  const sColor = config?.company?.secondary_color || '#4f46e5';

  const pShades = getPalette(pColor);
  const sShades = getPalette(sColor);

  let css = ':root {\n';
  for (const [shade, rgb] of Object.entries(pShades)) {
    css += `  --color-primary-${shade}: ${rgb};\n`;
  }
  for (const [shade, rgb] of Object.entries(sShades)) {
    css += `  --color-secondary-${shade}: ${rgb};\n`;
  }
  css += '}';

  console.log('DEBUG useHead CSS variables generated in app.vue successfully!');

  return {
    titleTemplate: (title) => (title ? `${title} - Job Portal` : "Job Portal"),
    style: [
      {
        id: 'theme-colors',
        innerHTML: css
      }
    ]
  };
});

// SSR-compatible theme config fetching
const { data, pending, error, refresh } = await useAsyncData(
  'theme-config',
  async () => {
    const { fetchThemeConfig } = useThemeConfig()
    const config = await fetchThemeConfig()
    return config
  },
  {
    // Don't block navigation if refetching
    default: () => null
  }
)
</script>

<style>
/* Custom animation for smoother bounce */
@keyframes bounce {
  0%, 100% {
    transform: translateY(0);
  }
  50% {
    transform: translateY(-10px);
  }
}

.animate-bounce {
  animation: bounce 1s infinite;
}
</style>
