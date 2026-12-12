import { defineStore } from 'pinia';
import type { ThemeConfig } from '~/types/theme';
import { buildThemeCssVariables } from '~/utils/palette';

export const useThemeStore = defineStore('theme', {
  state: () => ({
    config: null as ThemeConfig | null,
    loading: false,
    error: null as string | null,
  }),
  getters: {
    primaryColor: (state) => state.config?.company?.primary_color || '#2563eb',
    secondaryColor: (state) => state.config?.company?.secondary_color || '#4f46e5',
    cssVariables(state): Record<string, string> {
      const primaryColor = state.config?.company?.primary_color || '#2563eb';
      const secondaryColor = state.config?.company?.secondary_color || '#4f46e5';
      return buildThemeCssVariables(primaryColor, secondaryColor);
    },
  },
  actions: {
    setConfig(config: ThemeConfig | null) {
      this.config = config;
    },
    setLoading(loading: boolean) {
      this.loading = loading;
    },
    setError(error: string | null) {
      this.error = error;
    },
  },
});
