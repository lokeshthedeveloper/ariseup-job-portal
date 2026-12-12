<template>
  <div>
    <!-- Global Loader - Shows until theme config is loaded -->
    <div
      v-if="pending"
      class="fixed inset-0 z-[9999] flex items-center justify-center bg-gradient-to-br from-blue-50 via-white to-purple-50"
    >
      <div class="text-center">
        <div class="relative mb-8">
          <div class="w-24 h-24 mx-auto">
            <div
              class="absolute inset-0 border-4 border-blue-200 rounded-full animate-spin border-t-blue-600"
            ></div>
            <div
              class="absolute inset-3 bg-gradient-to-br from-blue-500 to-purple-600 rounded-full animate-pulse flex items-center justify-center"
            >
              <svg
                class="w-10 h-10 text-white"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"
                />
              </svg>
            </div>
          </div>
        </div>

        <h2 class="text-2xl font-bold text-gray-800 mb-2">Loading Your Experience</h2>
        <p class="text-gray-600 animate-pulse">Preparing your personalized job portal...</p>

        <div class="flex justify-center space-x-2 mt-6">
          <div class="w-3 h-3 bg-blue-600 rounded-full animate-bounce [animation-delay:0ms]"></div>
          <div
            class="w-3 h-3 bg-purple-600 rounded-full animate-bounce [animation-delay:150ms]"
          ></div>
          <div
            class="w-3 h-3 bg-blue-600 rounded-full animate-bounce [animation-delay:300ms]"
          ></div>
        </div>
      </div>
    </div>

    <!-- Error State -->
    <div
      v-else-if="error"
      class="fixed inset-0 z-[9999] flex items-center justify-center bg-gradient-to-br from-slate-50 to-slate-100"
    >
      <div
        class="text-center max-w-md mx-auto px-6 py-8 bg-white rounded-2xl shadow-lg border border-slate-200"
      >
        <div
          class="w-16 h-16 mx-auto mb-5 bg-amber-100 rounded-full flex items-center justify-center"
        >
          <svg class="w-8 h-8 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
            />
          </svg>
        </div>
        <h2 class="text-2xl font-bold text-slate-900 mb-2">{{ portalErrorTitle }}</h2>
        <p class="text-slate-600 mb-4">{{ error?.message || error }}</p>
      </div>
    </div>

    <!-- Main App Content -->
    <div v-else>
      <NuxtLayout>
        <NuxtPage />
      </NuxtLayout>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { buildThemeCssVariables } from '~/utils/palette';

const themeConfig = useState<any>('themeConfig');
const themeErrorCode = useState<string | null>('themeErrorCode', () => null);

const portalErrorTitle = computed(() => {
  switch (themeErrorCode.value) {
    case 'PORTAL_PENDING':
      return 'Portal Pending Approval';
    case 'PORTAL_DOMAIN_PENDING':
      return 'Domain Verification Pending';
    case 'PORTAL_SUSPENDED':
      return 'Portal Temporarily Unavailable';
    case 'PORTAL_REJECTED':
      return 'Portal Unavailable';
    default:
      return 'Portal Not Configured';
  }
});

useHead(() => {
  const config = themeConfig.value;
  const pColor = config?.company?.primary_color || '#2563eb';
  const sColor = config?.company?.secondary_color || '#4f46e5';
  const vars = buildThemeCssVariables(pColor, sColor);
  const companyName = config?.company?.name || 'Job Portal';
  const portalMode = config?.company?.portal_mode || 'corporate_erp';
  const activeLocale =
    portalMode === 'corporate_erp' ? 'en' : config?.tenant_settings?.default_locale || 'en';
  const fontFamily = config?.tenant_settings?.font_family || 'Inter';
  const faviconHref = config?.tenant_settings?.favicon_path || '/favicon.ico';

  let css = ':root {\n';
  for (const [varName, rgb] of Object.entries(vars)) {
    css += `  ${varName}: ${rgb};\n`;
  }
  css += `}\nbody { font-family: "${fontFamily}", "Inter", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }`;

  return {
    htmlAttrs: {
      lang: activeLocale,
    },
    titleTemplate: (title) => (title ? `${title} - ${companyName}` : companyName),
    link: [{ rel: 'icon', href: faviconHref }],
    style: [
      {
        id: 'theme-colors',
        innerHTML: css,
      },
    ],
  };
});

const { pending, error } = await useAsyncData(
  'theme-config',
  async () => {
    const { fetchThemeConfig } = useThemeConfig();
    return await fetchThemeConfig();
  },
  {
    default: () => null,
  },
);
</script>
