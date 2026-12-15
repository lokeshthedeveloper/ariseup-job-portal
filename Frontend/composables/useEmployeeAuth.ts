import { computed } from 'vue';
import { getCurrentHostname, portalFetch } from '~/utils/api';
import { useAuthStore } from '~/stores/auth';

interface CompanySummary {
  id: number;
  name: string;
  website: string | null;
  subdomain?: string | null;
}

export interface EmployeeMembershipSummary {
  id: number;
  employee_code: string;
  public_slug?: string | null;
  profile_visibility?: string;
  status: number;
  approval_status: 'pending' | 'approved' | 'rejected' | 'suspended' | string;
  approved_at?: string | null;
  joined_at?: string | null;
}

export interface EmployeeProfile {
  id: number;
  company_id: number;
  fullname: string;
  email: string;
  mobile_number: string;
  roles?: string[];
  permissions?: string[];
  membership?: EmployeeMembershipSummary | null;
  company: CompanySummary | null;
}

interface EmployeeAuthResponse {
  success: boolean;
  message?: string;
  error_code?: string;
  requires_ownership_verification?: boolean;
  requires_portal_activation?: boolean;
  requires_profile_selection?: boolean;
  requires_approval?: boolean;
  approval_status?: string;
  verification_methods?: string[];
  data?: {
    token?: string;
    employee?: EmployeeProfile;
    profiles?: Array<{
      employee_profile_id: number;
      employee_code: string;
      headline: string;
      public_slug: string;
    }>;
    stats?: Record<string, number>;
    analytics?: Record<string, any>;
    portal?: Record<string, string | null>;
  };
  errors?: Record<string, string[]>;
}

export const useEmployeeAuth = () => {
  const token = useCookie<string | null>('employee_portal_token', {
    sameSite: 'lax',
  });
  const employee = useState<EmployeeProfile | null>('employee-profile', () => null);
  const dashboardStats = useState<Record<string, number> | null>(
    'employee-dashboard-stats',
    () => null,
  );
  const dashboardAnalytics = useState<Record<string, any> | null>(
    'employee-dashboard-analytics',
    () => null,
  );
  const portalInfo = useState<Record<string, string | null> | null>(
    'employee-portal-info',
    () => null,
  );
  const loading = useState<boolean>('employee-auth-loading', () => false);
  const authError = useState<string | null>('employee-auth-error', () => null);

  const clearSession = () => {
    token.value = null;
    employee.value = null;
    dashboardStats.value = null;
    dashboardAnalytics.value = null;
    portalInfo.value = null;
    try {
      useAuthStore().clear();
    } catch {
      // ignore if pinia inactive
    }
  };

  const syncAuthStore = (emp: EmployeeProfile | null) => {
    try {
      const store = useAuthStore();
      if (emp) {
        store.setSession({
          persona: 'employee',
          user: emp,
          roles: emp.roles || [],
          permissions: emp.permissions || [],
        });
      } else {
        store.clear();
      }
    } catch {
      // ignore if pinia inactive
    }
  };

  const sendOtp = async (payload: { identifier: string; type: 'email' | 'phone' }) => {
    return await portalFetch<{ success: boolean; message: string }>('/api/employee/send-otp', {
      method: 'POST',
      body: {
        ...payload,
        hostname: getCurrentHostname(),
      },
    });
  };

  const register = async (payload: {
    fullname: string;
    email: string;
    password: string;
    password_confirmation: string;
    mobile_number: string;
    terms_accepted?: boolean;
    profile_label?: string;
    otp?: string;
    otp_type?: 'email' | 'phone';
  }) => {
    loading.value = true;
    authError.value = null;

    try {
      const response = await portalFetch<EmployeeAuthResponse>('/api/employee/register', {
        method: 'POST',
        body: {
          ...payload,
          hostname: getCurrentHostname(),
        },
      });

      if (response.data?.token) {
        token.value = response.data.token;
        employee.value = response.data?.employee || null;
        syncAuthStore(employee.value);
      } else {
        token.value = null;
      }
      return response;
    } catch (error: any) {
      authError.value =
        error?.data?.message ||
        error?.data?.errors?.email?.[0] ||
        error?.data?.errors?.terms_accepted?.[0] ||
        'Unable to create employee account.';
      throw error;
    } finally {
      loading.value = false;
    }
  };

  const login = async (payload: {
    email: string;
    password: string;
    employee_profile_id?: number;
    activate_portal?: boolean;
  }) => {
    loading.value = true;
    authError.value = null;

    try {
      const response = await portalFetch<EmployeeAuthResponse>('/api/employee/login', {
        method: 'POST',
        body: {
          ...payload,
          hostname: getCurrentHostname(),
        },
      });

      if (response.data?.token) {
        token.value = response.data.token;
        employee.value = response.data?.employee || null;
        syncAuthStore(employee.value);
      }
      return response;
    } catch (error: any) {
      authError.value =
        error?.data?.message || error?.data?.errors?.email?.[0] || 'Unable to log in.';
      throw error;
    } finally {
      loading.value = false;
    }
  };

  const fetchEmployee = async (force = false) => {
    if (!token.value) {
      return null;
    }

    if (employee.value && !force) {
      return employee.value;
    }

    try {
      const response = await portalFetch<EmployeeAuthResponse>('/api/employee/me', {
        token: token.value,
      });

      employee.value = response.data?.employee || null;
      syncAuthStore(employee.value);
      return employee.value;
    } catch {
      clearSession();
      return null;
    }
  };

  const fetchDashboard = async () => {
    if (!token.value) {
      return null;
    }

    const response = await portalFetch<EmployeeAuthResponse>('/api/employee/dashboard', {
      token: token.value,
    });

    employee.value = response.data?.employee || employee.value;
    dashboardStats.value = response.data?.stats || null;
    dashboardAnalytics.value = response.data?.analytics || null;
    portalInfo.value = response.data?.portal || null;

    return response.data;
  };

  const switchProfile = async (employeeProfileId: number) => {
    if (!token.value) {
      return null;
    }

    const response = await portalFetch<EmployeeAuthResponse>('/api/employee/switch-profile', {
      method: 'POST',
      token: token.value,
      body: {
        employee_profile_id: employeeProfileId,
        hostname: getCurrentHostname(),
      },
    });

    if (response.data?.token) {
      token.value = response.data.token;
      employee.value = response.data?.employee || employee.value;
      syncAuthStore(employee.value);
    }

    return response;
  };

  const logout = async () => {
    try {
      if (token.value) {
        await portalFetch('/api/employee/logout', {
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
    employee: computed(() => employee.value),
    dashboardStats: computed(() => dashboardStats.value),
    dashboardAnalytics: computed(() => dashboardAnalytics.value),
    portalInfo: computed(() => portalInfo.value),
    loading: computed(() => loading.value),
    authError: computed(() => authError.value),
    getCurrentHostname,
    sendOtp,
    register,
    login,
    fetchEmployee,
    fetchDashboard,
    switchProfile,
    logout,
    clearSession,
  };
};
