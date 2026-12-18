import { computed, type Component } from 'vue';
import type { ThemeConfig, ThemeConfigResponse } from '~/types/theme';
import { useThemeStore } from '~/stores/theme';
import { getCurrentHostname, portalFetch } from '~/utils/api';
import { normalizeThemeSlug, type ThemeSlug } from '~/utils/themeTokens';

const themeComponents = import.meta.glob<{ default?: Component }>('~/components/themes/**/*.vue', {
  eager: true,
});

const componentFileNames: Record<string, string> = {
  header: 'header.vue',
  footer: 'footer.vue',
  sidebar: 'sidebar.vue',
  navigation: 'navigation.vue',
  'hero-section': 'hero.vue',
  hero: 'hero.vue',
  slider: 'hero.vue',
  'employee-login': 'employee-login.vue',
  'employee-registration': 'employee-registration.vue',
  'employee-dashboard': 'employee-dashboard.vue',
  'banner-with-search-job-form': 'banner-with-search-job-form.vue',
  'why-choose-us': 'why-choose-us.vue',
  testimonial: 'testimonial.vue',
  'ready-to-get-started': 'ready-to-get-started.vue',
  'featured-companies': 'featured-companies.vue',
};

const componentAliases: Record<string, string[]> = {
  'hero-section': ['hero-section', 'hero', 'slider'],
  hero: ['hero-section', 'hero', 'slider'],
  'employee-login': ['employee-login', 'employeelogin', 'employee_login'],
  'employee-registration': [
    'employee-registration',
    'employeeregistration',
    'employee_registration',
  ],
  'employee-dashboard': ['employee-dashboard', 'employeedashboard', 'employee_dashboard'],
  'jobs-listing': ['jobs-listing', 'jobs_listing'],
  'job-details': ['job-details', 'job_details'],
  'company-listings': ['company-listings', 'company_listings'],
};

export const getThemeComponent = (componentPath: string) => {
  if (!componentPath) return null;

  const segments = componentPath.split('.');
  const theme = segments[0];
  const subfolder = segments[1] || 'components';
  const slug = segments[2];

  if (!theme || !slug) return null;

  const filename =
    componentFileNames[slug] || slug.charAt(0).toUpperCase() + slug.slice(1) + '.vue';
  const normalizedSearch = `/${theme}/${subfolder}/${filename}`.toLowerCase();

  const matchedKey = Object.keys(themeComponents).find((key) =>
    key.toLowerCase().endsWith(normalizedSearch),
  );

  if (matchedKey) {
    const mod = themeComponents[matchedKey];
    return mod?.default || (mod as Component) || null;
  }

  return null;
};

export const isDevThemeOverrideEnabled = (): boolean =>
  Boolean(import.meta.dev || process.env.NODE_ENV === 'development');

export const useThemeConfig = () => {
  const themeConfig = useState<ThemeConfig | null>('themeConfig', () => null);
  const loading = useState<boolean>('themeLoading', () => false);
  const error = useState<string | null>('themeError', () => null);
  const errorCode = useState<string | null>('themeErrorCode', () => null);
  const previewCompanyHost = useState<string | null>('previewCompanyHost', () => null);
  const isPreviewMode = useState<boolean>('isThemePreviewMode', () => false);

  const fetchThemeConfig = async (
    hostname?: string,
    previewToken?: string,
    themeOverride?: string,
  ): Promise<ThemeConfig | null> => {
    loading.value = true;
    error.value = null;
    errorCode.value = null;

    try {
      let token = previewToken;
      let explicitHost: string | undefined;
      let routeTheme = '';

      try {
        const route = useRoute();
        if (!token && typeof route.query.preview_token === 'string') {
          token = route.query.preview_token;
        }
        if (typeof route.query.preview_host === 'string' && route.query.preview_host.trim()) {
          explicitHost = route.query.preview_host.trim();
        }
        if (typeof route.query.theme === 'string' && route.query.theme.trim()) {
          routeTheme = route.query.theme.trim();
        }
      } catch {
        // ignore outside route setup
      }

      if (token) {
        isPreviewMode.value = true;
        if (explicitHost) {
          previewCompanyHost.value = explicitHost;
        }
        const previewRes = await portalFetch<ThemeConfigResponse>(
          `/api/company/config/preview/${encodeURIComponent(token)}`,
        );

        if (previewRes.success && previewRes.data) {
          if (!previewCompanyHost.value && previewRes.data.company?.subdomain) {
            previewCompanyHost.value = previewRes.data.company.subdomain;
          }
          themeConfig.value = previewRes.data;
          try {
            useThemeStore().setConfig(previewRes.data);
          } catch {
            // ignore
          }
          return previewRes.data;
        }

        isPreviewMode.value = false;
        previewCompanyHost.value = null;
        errorCode.value = 'PREVIEW_EXPIRED';
        error.value =
          previewRes.message || 'Theme preview session expired. Refresh from Company Dashboard.';
        return null;
      }

      isPreviewMode.value = false;
      previewCompanyHost.value = null;

      let devTheme = '';
      if (isDevThemeOverrideEnabled()) {
        if (themeOverride !== undefined) {
          devTheme = themeOverride.trim();
        } else if (routeTheme) {
          devTheme = routeTheme;
        } else if (import.meta.client) {
          try {
            devTheme = new URLSearchParams(window.location.search).get('theme')?.trim() || '';
          } catch {
            // ignore URL parse issues
          }
        }
      }

      const currentHostname = hostname || getCurrentHostname();
      const response = await portalFetch<ThemeConfigResponse>('/api/company/config', {
        method: 'POST',
        body: {
          hostname: currentHostname,
          ...(devTheme ? { theme: devTheme } : {}),
        },
      });

      if (response.success && response.data) {
        themeConfig.value = response.data;
        try {
          useThemeStore().setConfig(response.data);
        } catch {
          // ignore
        }
        return response.data;
      }

      error.value = response.message || 'Failed to load theme configuration';
      return null;
    } catch (err: any) {
      isPreviewMode.value = false;
      previewCompanyHost.value = null;
      const errorMessage = err.data?.message || err.message || 'Error fetching theme configuration';
      errorCode.value = err.data?.error_code || (previewToken ? 'PREVIEW_EXPIRED' : null);
      error.value = errorMessage;
      throw new Error(errorMessage, { cause: err });
    } finally {
      loading.value = false;
    }
  };

  const applyLivePreviewDraft = (draft: ThemeConfig) => {
    themeConfig.value = { ...draft, is_preview: true };
    isPreviewMode.value = true;
    try {
      useThemeStore().setConfig(themeConfig.value);
    } catch {
      // ignore
    }
  };

  const getComponentEntry = (componentSlug: string) => {
    if (!themeConfig.value?.components) return null;
    const aliases = componentAliases[componentSlug] || [componentSlug];
    for (const alias of aliases) {
      if (themeConfig.value.components[alias]) {
        return themeConfig.value.components[alias];
      }
    }
    return null;
  };

  const getComponentPath = (componentSlug: string): string | null => {
    return getComponentEntry(componentSlug)?.component_path || null;
  };

  /**
   * Resolve effective theme slug for any component using strict precedence:
   *  1. Explicit component override (`theme_slug` / `component_path` theme)
   *  2. Explicit "None" (`theme_id === null` -> 'default-theme')
   *  3. Inherited portal base theme (`theme.slug`)
   */
  const getComponentThemeSlug = (componentSlug: string): ThemeSlug => {
    const entry = getComponentEntry(componentSlug);
    if (entry) {
      if (entry.theme_slug) {
        return normalizeThemeSlug(entry.theme_slug);
      }
      if (entry.theme_id === null) {
        return 'default-theme';
      }
      if (entry.component_path) {
        const prefix = entry.component_path.split('.')[0];
        if (prefix) return normalizeThemeSlug(prefix);
      }
    }
    return normalizeThemeSlug(themeConfig.value?.theme?.slug);
  };

  const hasComponent = (componentSlug: string): boolean => {
    const entry = getComponentEntry(componentSlug);
    if (!entry) return false;
    const rawVis = entry.settings?.is_visible as unknown;
    if (rawVis === false || rawVis === 0 || rawVis === '0' || rawVis === 'false') return false;
    return true;
  };

  const isComponentVisible = (componentSlug: string, defaultVisible = true): boolean => {
    const entry = getComponentEntry(componentSlug);
    if (!entry) return defaultVisible;
    const rawVis = entry.settings?.is_visible as unknown;
    if (rawVis === false || rawVis === 0 || rawVis === '0' || rawVis === 'false') {
      return false;
    }
    if (rawVis === true || rawVis === 1 || rawVis === '1' || rawVis === 'true') {
      return true;
    }
    return defaultVisible;
  };

  const resolveThemeComponent = (componentSlug: string) => {
    const mappedPath = getComponentPath(componentSlug);
    if (mappedPath) {
      const comp = getThemeComponent(mappedPath);
      if (comp) return comp;
    }
    const baseSlug = themeConfig.value?.theme?.slug || 'default-theme';
    return (
      getThemeComponent(`${baseSlug}.components.${componentSlug}`) ||
      getThemeComponent(`default-theme.components.${componentSlug}`)
    );
  };

  const getPageMappingStyle = (
    mappingKey:
      | 'job_list'
      | 'job_details'
      | 'blog_list'
      | 'blog_details'
      | 'pages_details'
      | 'pricing_list'
      | 'resume_writing_service',
  ): string => {
    return themeConfig.value?.tenant_settings?.theme_page_mappings?.[mappingKey] || 'standard';
  };

  const layoutStructure = computed<string>(() => {
    return themeConfig.value?.tenant_settings?.layout_structure || 'default';
  });

  const registrationFormConfig = computed(() => {
    return themeConfig.value?.tenant_settings?.registration_form_config || {};
  });

  const primaryColor = computed(() => {
    return themeConfig.value?.company?.primary_color || '#2563eb';
  });

  const secondaryColor = computed(() => {
    return themeConfig.value?.company?.secondary_color || '#4f46e5';
  });

  const themeSlug = computed(() => {
    return themeConfig.value?.theme?.slug || 'default-theme';
  });

  const companyName = computed(() => {
    return themeConfig.value?.company?.name || 'Job Portal';
  });

  const company = computed(() => {
    return themeConfig.value?.company || null;
  });

  const logoSize = computed<'small' | 'medium' | 'large'>(() => {
    const val = themeConfig.value?.tenant_settings?.logo_size;
    return val === 'small' || val === 'large' ? val : 'medium';
  });

  const homeBannerImage = computed<string | null>(() => {
    return themeConfig.value?.tenant_settings?.home_banner_image || null;
  });

  const homeBannerPattern = computed<string>(() => {
    return themeConfig.value?.tenant_settings?.home_banner_pattern || 'auto';
  });

  const authSettings = computed(() => {
    return (
      themeConfig.value?.auth_settings || {
        enable_google_login: true,
        enable_linkedin_login: true,
        enable_email_password_login: true,
        global_google_enabled: true,
        global_linkedin_enabled: true,
        global_email_password_enabled: true,
        discovery_globally_enabled: true,
        company_discovery_enabled: true,
        allow_candidate_sharing_options: false,
      }
    );
  });

  return {
    themeConfig: computed(() => themeConfig.value),
    loading: computed(() => loading.value),
    error: computed(() => error.value),
    errorCode: computed(() => errorCode.value),
    isPreviewMode: computed(() => isPreviewMode.value),
    primaryColor,
    secondaryColor,
    themeSlug,
    layoutStructure,
    registrationFormConfig,
    companyName,
    company,
    authSettings,
    logoSize,
    homeBannerImage,
    homeBannerPattern,
    fetchThemeConfig,
    applyLivePreviewDraft,
    getComponentEntry,
    getComponentPath,
    getComponentThemeSlug,
    hasComponent,
    isComponentVisible,
    resolveThemeComponent,
    getThemeComponent,
    getPageMappingStyle,
  };
};
