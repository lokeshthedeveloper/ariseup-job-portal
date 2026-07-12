import { ref, computed } from "vue";
import type { Ref } from "vue";

export interface ThemeComponent {
  id: number;
  name: string;
  slug: string;
  theme: {
    id: number;
    name: string;
    slug: string;
  };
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

export const useThemeConfig = () => {
  const themeConfig = useState<ThemeConfig | null>('themeConfig', () => null);
  const loading = useState<boolean>('themeLoading', () => false);
  const error = useState<string | null>('themeError', () => null);

  const config = useRuntimeConfig();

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
        `${config.public.apiUrl}/api/company/config`,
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
        `${config.public.apiUrl}/api/company/config/clear-cache`,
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
   * Check if a component is enabled for the current theme
   */
  const hasComponent = (componentSlug: string): boolean => {
    if (!themeConfig.value) return false;
    return getComponent(componentSlug) !== null;
  };

  /**
   * Get component by slug
   */
  const getComponent = (componentSlug: string): ThemeComponent | null => {
    if (!themeConfig.value) return null;

    const aliases = componentSlugAliases[componentSlug] || [componentSlug];

    for (const alias of aliases) {
      if (themeConfig.value.components[alias]) {
        return themeConfig.value.components[alias];
      }
    }

    return null;
  };

  /**
   * Get theme slug for a specific component
   */
  const getComponentTheme = (componentSlug: string): string | null => {
    const component = getComponent(componentSlug);
    return component?.theme?.slug || null;
  };

  /**
   * Get theme slug
   */
  const themeSlug = computed(() => themeConfig.value?.theme?.slug || null);

  /**
   * Get company info
   */
  const company = computed(() => themeConfig.value?.company || null);

  /**
   * Get all enabled components
   */
  const enabledComponents = computed(() => {
    if (!themeConfig.value) return [];
    return Object.values(themeConfig.value.components);
  });

  return {
    themeConfig,
    loading,
    error,
    fetchThemeConfig,
    clearThemeCache,
    hasComponent,
    getComponent,
    getComponentTheme,
    themeSlug,
    company,
    enabledComponents,
  };
};
