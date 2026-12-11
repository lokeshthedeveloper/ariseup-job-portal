import { useAuthStore } from '~/stores/auth';

export default defineNuxtRouteMiddleware((to) => {
  const requiredPermission = to.meta?.requiredPermission as string | undefined;
  const requiredFeature = to.meta?.requiredFeature as string | undefined;

  if (!requiredPermission && !requiredFeature) {
    return;
  }

  const authStore = useAuthStore();

  if (requiredFeature && !authStore.hasFeature(requiredFeature)) {
    return navigateTo('/');
  }

  if (requiredPermission && !authStore.can(requiredPermission)) {
    return navigateTo('/');
  }
});
