import { ref, computed, defineAsyncComponent } from "vue";
import type { Ref } from "vue";

export interface ThemeComponent {
  slug: string;
  component_path: string;
}

export interface ThemeConfig {
  company: {
    id: number;
    name: string;
    logo: string | null;
    website: string | null;
    subdomain: string | null;
  };
  theme: {
    id: number;
    name: string;
    slug: string;
  };
  components: Record<string, ThemeComponent>;
  cached_at: string;
}

export interface ThemeConfigResponse {
  success: boolean;
  message: string;
  data: ThemeConfig | null;
}

const themeComponents = import.meta.glob("~/components/themes/**/*.vue");

const componentFileNames: Record<string, string> = {
  "header": "header.vue",
  "footer": "footer.vue",
  "navigation": "navigation.vue",
  "sidebar": "sidebar.vue",
  "hero-section": "hero.vue",
  "employee-login": "employee-login.vue",
  "employee-registration": "employee-registration.vue",
  "employee-dashboard": "employee-dashboard.vue",
  "banner-with-search-job-form": "banner-with-search-job-form.vue",
  "why-choose-us": "why-choose-us.vue",
  "testimonial": "testimonial.vue",
  "ready-to-get-started": "ready-to-get-started.vue",
  "featured-companies": "featured-companies.vue",
};

export const getThemeComponent = (componentPath: string) => {
  if (!componentPath) return null;

  const segments = componentPath.split(".");
  const theme = segments[0];
  const subfolder = segments[1] || "components";
  const slug = segments[2];

  if (!theme || !slug) return null;

  const filename = componentFileNames[slug] || (slug.charAt(0).toUpperCase() + slug.slice(1) + ".vue");
  const normalizedSearch = `/${theme}/${subfolder}/${filename}`.toLowerCase();

  const matchedKey = Object.keys(themeComponents).find((key) =>
    key.toLowerCase().endsWith(normalizedSearch)
  );

  if (matchedKey) {
    return defineAsyncComponent(themeComponents[matchedKey] as any);
  }

  return null;
};

export const useThemeConfig = () => {
  const themeConfig = useState<ThemeConfig | null>('themeConfig', () => null);
  const loading = useState<boolean>('themeLoading', () => false);
  const error = useState<string | null>('themeError', () => null);

  const config = useRuntimeConfig();
  const apiBaseUrl = (import.meta.server ? config.apiUrl : config.public.apiUrl) || config.public.apiUrl;

  const componentSlugAliases: Record<string, string[]> = {
    "employee-login": ["employee-login", "employeelogin", "employee_login"],
    "employee-registration": [
      "employee-registration",
      "employeeregistration",
      "employee_registration",
    ],
    "employee-dashboard": [
      "employee-dashboard",
      "employeedashboard",
      "employee_dashboard",
    ],
  };

  /**
   * Get current hostname - works on both server and client
   */
  const getCurrentHostname = (): string => {
    // Try to get hostname from request event (server-side)
    try {
      const event = useRequestEvent();
      if (event) {
        // Get from headers
        const host =
          event.node.req.headers.host ||
          (event.node.req.headers[":authority"] as string);
        if (host) {
          // Remove port if present
          return host.split(":")[0];
        }
      }
    } catch (e) {
      // Not on server or request event not available
    }

    // Fallback to client-side window
    if (import.meta.client) {
      return window.location.hostname;
    }

    // Final fallback
    return "localhost";
  };

  /**
   * Fetch theme configuration from API
   */
  const fetchThemeConfig = async (
    hostname?: string,
  ): Promise<ThemeConfig | null> => {
    loading.value = true;
    error.value = null;

    try {
      // Get hostname from parameter or detect it automatically
      const currentHostname = hostname || getCurrentHostname();

      const response = await $fetch<ThemeConfigResponse>(
        `${apiBaseUrl}/api/company/config`,
        {
          method: "POST",
          body: {
            hostname: currentHostname,
          },
        },
      );

      if (response.success && response.data) {
        themeConfig.value = response.data;
        return response.data;
      } else {
        error.value = response.message || "Failed to load theme configuration";
        return null;
      }
    } catch (err: any) {
      const errorMessage = err.data?.message || err.message || "Error fetching theme configuration";
      error.value = errorMessage;
      console.error("Theme config error:", err);
      // Throw error so useAsyncData captures it
      throw new Error(errorMessage);
    } finally {
      loading.value = false;
    }
  };

  /**
   * Clear theme cache on the server
   */
  const clearThemeCache = async (hostname?: string): Promise<boolean> => {
    try {
      const currentHostname = hostname || getCurrentHostname();

      const response = await $fetch<{ success: boolean }>(
        `${apiBaseUrl}/api/company/config/clear-cache`,
        {
          method: "POST",
          body: {
            hostname: currentHostname,
          },
        },
      );

      if (response.success) {
        // Refetch after clearing cache
        await fetchThemeConfig(hostname);
      }

      return response.success;
    } catch (err) {
      console.error("Error clearing theme cache:", err);
      return false;
    }
  };

  /**
   * Get component path by slug
   */
  const getComponentPath = (componentSlug: string): string | null => {
    if (!themeConfig.value) return null;

    const aliases = componentSlugAliases[componentSlug] || [componentSlug];

    for (const alias of aliases) {
      if (themeConfig.value.components[alias]?.component_path) {
        return themeConfig.value.components[alias].component_path;
      }
    }

    return null;
  };

  /**
   * Check if a component is enabled for the current theme
   */
  const hasComponent = (componentSlug: string): boolean => {
    return getComponentPath(componentSlug) !== null;
  };

  /**
   * Get theme slug
   */
  const themeSlug = computed(() => themeConfig.value?.theme?.slug || null);

  /**
   * Get company info
   */
  const company = computed(() => themeConfig.value?.company || null);

  return {
    themeConfig,
    loading,
    error,
    fetchThemeConfig,
    clearThemeCache,
    hasComponent,
    getComponentPath,
    getThemeComponent,
    themeSlug,
    company,
  };
};
