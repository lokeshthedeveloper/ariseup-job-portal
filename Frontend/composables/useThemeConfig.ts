import { computed, defineAsyncComponent } from "vue";
import type { ThemeConfig, ThemeConfigResponse } from "~/types/theme";
import { useThemeStore } from "~/stores/theme";
import { getApiBaseUrl, getCurrentHostname } from "~/utils/api";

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
  const errorCode = useState<string | null>('themeErrorCode', () => null);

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
   * Fetch theme configuration from API
   */
  const fetchThemeConfig = async (
    hostname?: string,
  ): Promise<ThemeConfig | null> => {
    loading.value = true;
    error.value = null;
    errorCode.value = null;

    try {
      const currentHostname = hostname || getCurrentHostname();
      const apiBaseUrl = getApiBaseUrl();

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

        try {
          useThemeStore().setConfig(response.data);
        } catch {
          // Ignore hydration sync edge cases
        }

        return response.data;
      } else {
        error.value = response.message || "Failed to load theme configuration";
        return null;
      }
    } catch (err: any) {
      const errorMessage = err.data?.message || err.message || "Error fetching theme configuration";
      errorCode.value = err.data?.error_code || null;
      error.value = errorMessage;
      throw new Error(errorMessage);
    } finally {
      loading.value = false;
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
    hasComponent,
    getComponentPath,
    getThemeComponent,
    themeSlug,
    company,
  };
};
