import { computed } from 'vue';
import { getCurrentHostname, portalFetch } from '~/utils/api';
import { useAuthStore } from '~/stores/auth';

export const useReferralAuth = () => {
  const token = useCookie<string | null>('referral_portal_token', {
    sameSite: 'lax',
  });
  const partner = useState<Record<string, any> | null>('referral-partner-profile', () => null);
  const loading = useState<boolean>('referral-auth-loading', () => false);

  const syncAuthStore = (
    p: Record<string, any> | null,
    roles: string[] = [],
    permissions: string[] = [],
  ) => {
    try {
      const store = useAuthStore();
      if (p) {
        store.setSession({
          persona: 'referral',
          user: p,
          roles,
          permissions,
        });
      } else {
        store.clear();
      }
    } catch {
      // ignore if pinia inactive
    }
  };

  const clearSession = () => {
    token.value = null;
    partner.value = null;
    syncAuthStore(null);
  };

  const register = async (payload: Record<string, any>) => {
    loading.value = true;
    try {
      const res = await portalFetch<any>('/api/referral/register', {
        method: 'POST',
        body: { ...payload, hostname: getCurrentHostname() },
      });
      if (res?.data?.token) {
        token.value = res.data.token;
        partner.value = res.data.partner || null;
        syncAuthStore(partner.value, res.data.roles || [], res.data.permissions || []);
      }
      return res;
    } finally {
      loading.value = false;
    }
  };

  const login = async (email: string, password: string) => {
    loading.value = true;
    try {
      const res = await portalFetch<any>('/api/referral/login', {
        method: 'POST',
        body: { email, password, hostname: getCurrentHostname() },
      });
      if (res?.data?.token) {
        token.value = res.data.token;
        partner.value = res.data.partner || null;
        syncAuthStore(partner.value, res.data.roles || [], res.data.permissions || []);
      }
      return res;
    } finally {
      loading.value = false;
    }
  };

  const fetchPartner = async (force = false) => {
    if (!token.value) return null;
    if (partner.value && !force) return partner.value;
    try {
      const res = await portalFetch<any>('/api/referral/me', { token: token.value });
      partner.value = res?.data?.partner || null;
      syncAuthStore(partner.value, res?.data?.roles || [], res?.data?.permissions || []);
      return partner.value;
    } catch {
      clearSession();
      return null;
    }
  };

  const logout = async () => {
    try {
      if (token.value) {
        await portalFetch('/api/referral/logout', { method: 'POST', token: token.value });
      }
    } finally {
      clearSession();
    }
  };

  return {
    token,
    partner: computed(() => partner.value),
    loading: computed(() => loading.value),
    register,
    login,
    fetchPartner,
    logout,
    clearSession,
  };
};
