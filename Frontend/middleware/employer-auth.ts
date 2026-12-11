export default defineNuxtRouteMiddleware(async () => {
  const { token, fetchEmployer } = useEmployerAuth();

  if (!token.value) {
    return navigateTo('/employer/login');
  }

  const employer = await fetchEmployer();

  if (!employer) {
    return navigateTo('/employer/login');
  }
});
