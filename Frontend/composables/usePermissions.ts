import { computed } from 'vue';
import { useAuthStore } from '~/stores/auth';
import { useThemeStore } from '~/stores/theme';

export const usePermissions = () => {
  const authStore = useAuthStore();
  const themeStore = useThemeStore();

  const enabledFeatures = computed(() => themeStore.config?.enabled_features || []);

  const hasFeature = (featureKey: string): boolean => {
    return authStore.hasFeature(featureKey);
  };

  const can = (permissionKey: string): boolean => {
    return authStore.can(permissionKey);
  };

  return {
    enabledFeatures,
    roles: computed(() => authStore.roles),
    permissions: computed(() => authStore.permissions),
    hasFeature,
    can,
  };
};
