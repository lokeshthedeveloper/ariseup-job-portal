export default defineNuxtRouteMiddleware(async () => {
  const { token, fetchPartner } = useReferralAuth();

  if (!token.value) {
    return navigateTo('/referral/login');
  }

  const p = await fetchPartner();
  if (!p) {
    return navigateTo('/referral/login');
  }
});
