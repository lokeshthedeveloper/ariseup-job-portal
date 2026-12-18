import { computed } from 'vue';
import { getCurrentHostname, portalFetch, uploadWithProgress } from '~/utils/api';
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
  first_name?: string | null;
  last_name?: string | null;
  email: string;
  mobile_number: string;
  has_uploaded_resume?: boolean;
  is_premium?: boolean;
  subscription_status?: string | null;
  roles?: string[];
  permissions?: string[];
  membership?: EmployeeMembershipSummary | null;
  profile?: {
    id: number;
    headline?: string | null;
    profile_completion_score?: number;
    public_slug?: string | null;
    privacy_mode?: string;
    sharing_consent?: boolean;
    selected_discovery_company_ids?: number[];
    resume_file_name?: string | null;
  } | null;
  resume?: {
    id: number;
    original_filename?: string | null;
    file_type?: string | null;
    file_size?: number | null;
    parsing_status?: string | null;
    parsing_error?: string | null;
  } | null;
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
    needs_resume_onboarding?: boolean;
    has_uploaded_resume?: boolean;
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

  const register = async (
    payload: {
      fullname?: string;
      first_name?: string;
      last_name?: string;
      email: string;
      password: string;
      password_confirmation: string;
      mobile_number: string;
      terms_accepted?: boolean;
      privacy_policy_accepted?: boolean;
      privacy_mode?: string;
      sharing_consent?: boolean;
      cross_company_sharing_consent?: boolean;
      selected_discovery_company_ids?: number[];
      profile_label?: string;
      otp?: string;
      otp_type?: 'email' | 'phone';
      resume?: File | null;
    },
    onUploadProgress?: (percent: number) => void,
  ) => {
    loading.value = true;
    authError.value = null;

    try {
      let response: EmployeeAuthResponse;
      if (payload.resume instanceof File) {
        const fd = new FormData();
        fd.append('hostname', getCurrentHostname());
        Object.entries(payload).forEach(([k, v]) => {
          if (v === undefined || v === null || v === '') return;
          if (k === 'resume' && v instanceof File) {
            fd.append('resume', v);
          } else if (Array.isArray(v)) {
            v.forEach((item) => fd.append(`${k}[]`, String(item)));
          } else if (typeof v === 'boolean') {
            fd.append(k, v ? '1' : '0');
          } else {
            fd.append(k, String(v));
          }
        });
        response = await uploadWithProgress<EmployeeAuthResponse>('/api/employee/register', fd, {
          onProgress: onUploadProgress,
        });
      } else {
        response = await portalFetch<EmployeeAuthResponse>('/api/employee/register', {
          method: 'POST',
          body: {
            ...payload,
            hostname: getCurrentHostname(),
          },
        });
      }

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
        error?.data?.errors?.resume?.[0] ||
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

  const verifySocialLink = async (payload: {
    linking_token: string;
    password?: string;
    otp?: string;
    otp_type?: 'email' | 'phone';
  }) => {
    loading.value = true;
    authError.value = null;
    try {
      const response = await portalFetch<EmployeeAuthResponse>('/api/auth/social/verify-link', {
        method: 'POST',
        body: {
          ...payload,
          hostname: getCurrentHostname(),
        },
      });
      if (response.data?.token) {
        token.value = response.data.token;
        await fetchEmployee(true);
      }
      return response;
    } catch (error: any) {
      authError.value = error?.data?.message || 'Unable to verify social account link.';
      throw error;
    } finally {
      loading.value = false;
    }
  };

  const setSessionToken = async (newToken: string) => {
    token.value = newToken;
    return await fetchEmployee(true);
  };

  const exchangeSocialCode = async (oauthCode: string) => {
    loading.value = true;
    authError.value = null;
    try {
      const response = await portalFetch<{
        success: boolean;
        message?: string;
        data?: {
          token: string;
          persona?: string;
          needs_resume_onboarding?: boolean;
          provider?: string;
        };
      }>('/api/auth/social/exchange', {
        method: 'POST',
        body: { oauth_code: oauthCode },
      });
      if (response.data?.token) {
        token.value = response.data.token;
        await fetchEmployee(true);
      }
      return response;
    } catch (error: any) {
      authError.value = error?.data?.message || 'Unable to complete social sign-in.';
      throw error;
    } finally {
      loading.value = false;
    }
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
    verifySocialLink,
    setSessionToken,
    exchangeSocialCode,
    logout,
    clearSession,
  };
};
