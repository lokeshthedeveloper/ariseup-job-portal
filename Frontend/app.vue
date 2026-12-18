<template>
  <div>
    <!-- Global Loader - Shows until theme config is loaded -->
    <div
      v-if="pending && !themeConfig"
      class="fixed inset-0 z-[9999] flex items-center justify-center bg-gradient-to-br from-primary-50 via-white to-secondary-50"
    >
      <div class="text-center">
        <div class="relative mb-8">
          <div class="w-24 h-24 mx-auto">
            <div
              class="absolute inset-0 border-4 border-primary-200 rounded-full animate-spin border-t-primary-600"
            ></div>
            <div
              class="absolute inset-3 bg-gradient-to-br from-primary-500 to-secondary-600 rounded-full animate-pulse flex items-center justify-center"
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

        <h2 class="text-2xl font-bold text-slate-800 mb-2">Loading Your Experience</h2>
        <p class="text-slate-600 animate-pulse">Preparing your personalized job portal...</p>

        <div class="flex justify-center space-x-2 mt-6">
          <div
            class="w-3 h-3 bg-primary-600 rounded-full animate-bounce [animation-delay:0ms]"
          ></div>
          <div
            class="w-3 h-3 bg-secondary-600 rounded-full animate-bounce [animation-delay:150ms]"
          ></div>
          <div
            class="w-3 h-3 bg-primary-600 rounded-full animate-bounce [animation-delay:300ms]"
          ></div>
        </div>
      </div>
    </div>

    <!-- Error State -->
    <div
      v-else-if="error || themeError"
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
        <p class="text-slate-600 mb-4">{{ error?.message || error || themeError }}</p>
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
import { computed, onBeforeUnmount, onMounted, watch } from 'vue';
import { isDevThemeOverrideEnabled } from '~/composables/useThemeConfig';
import { buildThemeCssVariables } from '~/utils/palette';
import { getFontStylesheetUrl } from '~/utils/themeTokens';

const route = useRoute();
const router = useRouter();
const themeConfig = useState<any>('themeConfig');
const themeError = useState<string | null>('themeError', () => null);
const themeErrorCode = useState<string | null>('themeErrorCode', () => null);
const { applyLivePreviewDraft, isPreviewMode } = useThemeConfig();

const portalErrorTitle = computed(() => {
  switch (themeErrorCode.value) {
    case 'PREVIEW_EXPIRED':
      return 'Preview Session Expired';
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
  const rawFont = String(config?.tenant_settings?.font_family || 'Plus Jakarta Sans').trim();
  const fontFamily = rawFont.replace(/["\\;\n\r{}]/g, '') || 'Plus Jakarta Sans';
  const isSerifFont = ['merriweather', 'playfair display', 'lora'].includes(
    fontFamily.toLowerCase(),
  );
  const faviconHref = config?.tenant_settings?.favicon_path || '/favicon.ico';
  const componentFonts = Object.values(config?.components || {})
    .map((entry: any) => String(entry?.settings?.font_family || '').trim())
    .filter(Boolean);
  const fontStylesheetHref = getFontStylesheetUrl([fontFamily, ...componentFonts]);

  const sansStack = `"${fontFamily}", "Plus Jakarta Sans", "Inter", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif`;
  const serifStack = isSerifFont
    ? `"${fontFamily}", "Merriweather", "Playfair Display", Georgia, Cambria, serif`
    : '"Playfair Display", Georgia, Cambria, serif';

  let css = ':root {\n';
  for (const [varName, rgb] of Object.entries(vars)) {
    css += `  ${varName}: ${rgb};\n`;
  }
  css += `  --portal-font-sans: ${sansStack};\n`;
  css += `  --portal-font-serif: ${serifStack};\n`;
  css += `  --portal-font-family: ${isSerifFont ? 'var(--portal-font-serif)' : 'var(--portal-font-sans)'};\n`;
  css += '}\n';
  css += 'html, body { font-family: var(--portal-font-family); }';

  return {
    htmlAttrs: {
      lang: activeLocale,
    },
    titleTemplate: (title) => (title ? `${title} - ${companyName}` : companyName),
    link: [
      { rel: 'icon', href: faviconHref },
      { rel: 'stylesheet', href: fontStylesheetHref },
    ],
    style: [
      {
        id: 'theme-colors',
        innerHTML: css,
      },
    ],
  };
});

const getTrustedParentOrigins = (): Set<string> => {
  const origins = new Set<string>();
  if (typeof window === 'undefined') return origins;
  if (window.location?.origin) {
    origins.add(window.location.origin);
  }
  if (typeof document !== 'undefined' && document.referrer) {
    try {
      const refOrigin = new URL(document.referrer).origin;
      if (refOrigin && refOrigin !== 'null') {
        origins.add(refOrigin);
      }
    } catch {
      // ignore invalid referrer
    }
  }
  return origins;
};

const getPostMessageTargetOrigin = (): string | null => {
  if (typeof window === 'undefined') return null;
  if (typeof document !== 'undefined' && document.referrer) {
    try {
      const refOrigin = new URL(document.referrer).origin;
      if (refOrigin && refOrigin !== 'null') {
        return refOrigin;
      }
    } catch {
      // fall through
    }
  }
  return window.location?.origin || null;
};

const isPreviewSessionActive = () => Boolean(isPreviewMode.value);

const postPreviewToParent = (payload: Record<string, any>) => {
  if (typeof window === 'undefined' || window.parent === window) return;
  if (!isPreviewSessionActive()) return;
  const targetOrigin = getPostMessageTargetOrigin();
  if (!targetOrigin) return;
  window.parent.postMessage(payload, targetOrigin);
};

const focusPreviewSection = (slug: string) => {
  if (typeof window === 'undefined' || typeof document === 'undefined') return;
  if (
    slug === 'header' ||
    slug === 'navigation' ||
    slug === 'candidate-header' ||
    slug === 'employer-header'
  ) {
    window.scrollTo({ top: 0, behavior: 'smooth' });
    return;
  }
  if (slug === 'footer') {
    window.scrollTo({ top: document.body.scrollHeight, behavior: 'smooth' });
    return;
  }
  const safeSlug = slug.replace(/[^a-z0-9_-]/gi, '');
  if (!safeSlug) return;
  const target =
    document.querySelector(`[data-component="${safeSlug}"]`) ||
    document.querySelector(`[data-component-slug="${safeSlug}"]`) ||
    document.getElementById(safeSlug);
  if (target instanceof HTMLElement) {
    target.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }
};

const handlePreviewMessage = async (event: MessageEvent) => {
  if (!isPreviewSessionActive()) return;
  if (typeof window !== 'undefined' && event.source !== window.parent) return;
  if (!getTrustedParentOrigins().has(event.origin)) return;
  const payload = event.data;
  if (!payload || typeof payload !== 'object') return;

  if (payload.type === 'DEMO_PORTAL_THEME_PREVIEW' && payload.config) {
    applyLivePreviewDraft(payload.config);
    return;
  }

  if (payload.type === 'DEMO_PORTAL_FOCUS_COMPONENT' && typeof payload.slug === 'string') {
    focusPreviewSection(payload.slug);
    return;
  }

  if (
    payload.type === 'DEMO_PORTAL_NAVIGATE' &&
    typeof payload.path === 'string' &&
    payload.path.startsWith('/') &&
    !payload.path.startsWith('//')
  ) {
    const query: Record<string, any> = {};
    if (typeof route.query.preview_token === 'string') {
      query.preview_token = route.query.preview_token;
    }
    if (typeof route.query.preview_host === 'string') {
      query.preview_host = route.query.preview_host;
    }
    await navigateTo({ path: payload.path, query });
    postPreviewToParent({ type: 'DEMO_PORTAL_PREVIEW_READY', path: payload.path });
  }
};

let unregisterPreviewRouterGuard: (() => void) | null = null;

watch(
  () => route.path,
  (newPath) => {
    postPreviewToParent({ type: 'DEMO_PORTAL_ROUTE_CHANGED', path: newPath });
  },
);

onMounted(() => {
  window.addEventListener('message', handlePreviewMessage);
  unregisterPreviewRouterGuard = router.beforeEach((to, from) => {
    const token =
      typeof route.query.preview_token === 'string'
        ? route.query.preview_token
        : typeof from.query.preview_token === 'string'
          ? from.query.preview_token
          : '';
    const host =
      typeof route.query.preview_host === 'string'
        ? route.query.preview_host
        : typeof from.query.preview_host === 'string'
          ? from.query.preview_host
          : '';

    if (
      (isPreviewMode.value || Boolean(token)) &&
      token &&
      typeof to.query.preview_token !== 'string'
    ) {
      return {
        path: to.path,
        hash: to.hash,
        query: {
          ...to.query,
          preview_token: token,
          ...(host && typeof to.query.preview_host !== 'string' ? { preview_host: host } : {}),
        },
      };
    }

    return true;
  });

  if (isPreviewSessionActive()) {
    postPreviewToParent({ type: 'DEMO_PORTAL_PREVIEW_READY', path: route.path });
  }
});

onBeforeUnmount(() => {
  window.removeEventListener('message', handlePreviewMessage);
  if (unregisterPreviewRouterGuard) {
    unregisterPreviewRouterGuard();
    unregisterPreviewRouterGuard = null;
  }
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

if (isDevThemeOverrideEnabled()) {
  watch(
    () => (typeof route.query.theme === 'string' ? route.query.theme.trim() : ''),
    async (nextTheme, prevTheme) => {
      if (nextTheme === prevTheme || typeof route.query.preview_token === 'string') return;
      const { fetchThemeConfig } = useThemeConfig();
      await fetchThemeConfig(undefined, undefined, nextTheme);
    },
  );
}
</script>
