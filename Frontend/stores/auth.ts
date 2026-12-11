import { defineStore } from 'pinia';
import { useThemeStore } from '~/stores/theme';

export type PortalPersona = 'employee' | 'employer' | 'referral' | null;

export const useAuthStore = defineStore('auth', {
  state: () => ({
    persona: null as PortalPersona,
    user: null as Record<string, any> | null,
    roles: [] as string[],
    permissions: [] as string[],
  }),
  getters: {
    isAuthenticated: (state) => Boolean(state.user),
    enabledFeatures(): string[] {
      const themeStore = useThemeStore();
      return themeStore.config?.enabled_features || [];
    },
  },
  actions: {
    setSession(payload: {
      persona: PortalPersona;
      user: Record<string, any> | null;
      roles?: string[];
      permissions?: string[];
    }) {
      this.persona = payload.persona;
      this.user = payload.user;
      this.roles = payload.roles || [];
      this.permissions = payload.permissions || [];
    },
    clear() {
      this.persona = null;
      this.user = null;
      this.roles = [];
      this.permissions = [];
    },
    hasFeature(featureKey: string): boolean {
      const themeStore = useThemeStore();
      const features = themeStore.config?.enabled_features;
      if (!features || features.length === 0) return true;
      return features.includes(featureKey);
    },
    can(permissionKey: string): boolean {
      const [featureKey] = permissionKey.split('.');
      if (featureKey && !this.hasFeature(featureKey)) {
        return false;
      }
      if (this.permissions.length === 0) {
        return true;
      }
      return this.permissions.includes(permissionKey);
    },
  },
});
