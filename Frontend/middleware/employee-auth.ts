export default defineNuxtRouteMiddleware(async () => {
  const { token, fetchEmployee } = useEmployeeAuth();

  if (!token.value) {
    return navigateTo("/employee/login");
  }

  const employee = await fetchEmployee();

  if (!employee) {
    return navigateTo("/employee/login");
  }
});
