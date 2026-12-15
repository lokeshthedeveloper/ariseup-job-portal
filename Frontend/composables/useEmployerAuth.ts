import { computed } from 'vue';
import { getCurrentHostname, portalFetch } from '~/utils/api';
import { useAuthStore } from '~/stores/auth';

export const useEmployerAuth = () => {
  const token = useCookie<string | null>('employer_portal_token', {
    sameSite: 'lax',
  });
  const employer = useState<Record<string, any> | null>('employer-profile', () => null);
  const dashboardStats = useState<Record<string, any> | null>(
    'employer-dashboard-stats',
    () => null,
  );
  const dashboardAnalytics = useState<Record<string, any> | null>(
    'employer-dashboard-analytics',
    () => null,
  );
  const recentJobs = useState<Array<Record<string, any>>>('employer-recent-jobs', () => []);
  const loading = useState<boolean>('employer-auth-loading', () => false);
  const authError = useState<string | null>('employer-auth-error', () => null);

  const syncAuthStore = (
    emp: Record<string, any> | null,
    roles: string[] = [],
    permissions: string[] = [],
  ) => {
    try {
      const store = useAuthStore();
      if (emp) {
        store.setSession({
          persona: 'employer',
          user: emp,
          roles,
          permissions,
        });
      } else {
        store.clear();
      }
    } catch {
      // Pinia may not be initialized during isolated setup
    }
  };

  const clearSession = () => {
    token.value = null;
    employer.value = null;
    dashboardStats.value = null;
    dashboardAnalytics.value = null;
    recentJobs.value = [];
    syncAuthStore(null);
  };

  const sendOtp = async (identifier: string, type: 'email' | 'phone') => {
    return await portalFetch('/api/employer/send-otp', {
      method: 'POST',
      body: { identifier, type, hostname: getCurrentHostname() },
    });
  };

  const register = async (payload: Record<string, any>) => {
    loading.value = true;
    authError.value = null;
    try {
      const res = await portalFetch<any>('/api/employer/register', {
        method: 'POST',
        body: { ...payload, hostname: getCurrentHostname() },
      });
      if (res?.data?.token) {
        token.value = res.data.token;
        employer.value = res.data.employer || null;
        syncAuthStore(employer.value, res.data.roles || [], res.data.permissions || []);
      }
      return res;
    } catch (err: any) {
      authError.value = err?.data?.message || 'Registration failed.';
      throw err;
    } finally {
      loading.value = false;
    }
  };

  const login = async (email: string, password: string) => {
    loading.value = true;
    authError.value = null;
    try {
      const res = await portalFetch<any>('/api/employer/login', {
        method: 'POST',
        body: { email, password, hostname: getCurrentHostname() },
      });
      if (res?.data?.token) {
        token.value = res.data.token;
        employer.value = res.data.employer || null;
        syncAuthStore(employer.value, res.data.roles || [], res.data.permissions || []);
      }
      return res;
    } catch (err: any) {
      authError.value = err?.data?.message || 'Invalid credentials.';
      throw err;
    } finally {
      loading.value = false;
    }
  };

  const fetchEmployer = async (force = false) => {
    if (!token.value) return null;
    if (employer.value && !force) return employer.value;

    try {
      const res = await portalFetch('/api/employer/me', { token: token.value });
      employer.value = res?.data?.employer || null;
      syncAuthStore(employer.value, res?.data?.roles || [], res?.data?.permissions || []);
      return employer.value;
    } catch {
      clearSession();
      return null;
    }
  };

  const fetchDashboard = async () => {
    if (!token.value) return null;
    const res = await portalFetch<any>('/api/employer/dashboard', { token: token.value });
    if (res?.data) {
      employer.value = res.data.employer || employer.value;
      dashboardStats.value = res.data.stats || null;
      dashboardAnalytics.value = res.data.analytics || null;
      recentJobs.value = res.data.recentJobs || [];
    }
    return res?.data || null;
  };

  const updateProfile = async (payload: Record<string, any>) => {
    if (!token.value) throw new Error('Not authenticated');
    const res = await portalFetch<any>('/api/employer/profile', {
      method: 'PUT',
      token: token.value,
      body: payload,
    });
    if (res?.data) {
      employer.value = res.data;
    }
    return res;
  };

  const uploadLogo = async (file: File) => {
    if (!token.value) throw new Error('Not authenticated');
    const formData = new FormData();
    formData.append('logo', file);
    const res = await portalFetch<any>('/api/employer/profile/logo', {
      method: 'POST',
      token: token.value,
      body: formData,
    });
    if (res?.data?.logo_url && employer.value) {
      employer.value = { ...employer.value, logo_url: res.data.logo_url };
    }
    return res;
  };

  const logout = async () => {
    try {
      if (token.value) {
        await portalFetch('/api/employer/logout', {
          method: 'POST',
          token: token.value,
        });
      }
    } finally {
      clearSession();
    }
  };

  return {
    token,
    employer: computed(() => employer.value),
    dashboardStats: computed(() => dashboardStats.value),
    dashboardAnalytics: computed(() => dashboardAnalytics.value),
    recentJobs: computed(() => recentJobs.value),
    loading: computed(() => loading.value),
    authError: computed(() => authError.value),
    sendOtp,
    register,
    login,
    fetchEmployer,
    fetchDashboard,
    updateProfile,
    uploadLogo,
    logout,
    clearSession,
    syncAuthStore,
  };
};
