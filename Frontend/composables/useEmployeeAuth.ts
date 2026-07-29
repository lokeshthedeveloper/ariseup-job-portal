import { computed } from "vue";

interface CompanySummary {
  id: number;
  name: string;
  website: string | null;
  subdomain?: string | null;
}

export interface EmployeeProfile {
  id: number;
  company_id: number;
  fullname: string;
  email: string;
  mobile_number: string;
  company: CompanySummary | null;
}

interface EmployeeAuthResponse {
  success: boolean;
  message?: string;
  data?: {
    token?: string;
    employee?: EmployeeProfile;
    stats?: Record<string, number>;
    portal?: Record<string, string | null>;
  };
  errors?: Record<string, string[]>;
}

export const useEmployeeAuth = () => {
  const config = useRuntimeConfig();
  const apiBaseUrl =
    (import.meta.server ? config.apiUrl : config.public.apiUrl) ||
    config.public.apiUrl;
  const token = useCookie<string | null>("employee_portal_token", {
    sameSite: "lax",
  });
  const employee = useState<EmployeeProfile | null>(
    "employee-profile",
    () => null,
  );
  const dashboardStats = useState<Record<string, number> | null>(
    "employee-dashboard-stats",
    () => null,
  );
  const portalInfo = useState<Record<string, string | null> | null>(
    "employee-portal-info",
    () => null,
  );
  const loading = useState<boolean>("employee-auth-loading", () => false);
  const authError = useState<string | null>("employee-auth-error", () => null);

  const getCurrentHostname = (): string => {
    try {
      const event = useRequestEvent();
      const host =
        event?.node.req.headers.host ||
        (event?.node.req.headers[":authority"] as string | undefined);

      if (host) {
        return host.split(":")[0];
      }
    } catch {
      // ignore server lookup issues
    }

    if (import.meta.client) {
      return window.location.hostname;
    }

    return "localhost";
  };

  const authHeaders = () => ({
    Authorization: `Bearer ${token.value}`,
    "X-Portal-Hostname": getCurrentHostname(),
  });

  const clearSession = () => {
    token.value = null;
    employee.value = null;
    dashboardStats.value = null;
    portalInfo.value = null;
  };

  const register = async (payload: {
    fullname: string;
    email: string;
    password: string;
    password_confirmation: string;
    mobile_number: string;
  }) => {
    loading.value = true;
    authError.value = null;

    try {
      const response = await $fetch<EmployeeAuthResponse>(
        `${apiBaseUrl}/api/employee/register`,
        {
          method: "POST",
          body: {
            ...payload,
            hostname: getCurrentHostname(),
          },
        },
      );

      token.value = response.data?.token || null;
      employee.value = response.data?.employee || null;
      return response;
    } catch (error: any) {
      authError.value =
        error?.data?.message ||
        error?.data?.errors?.email?.[0] ||
        "Unable to create employee account.";
      throw error;
    } finally {
      loading.value = false;
    }
  };

  const login = async (payload: { email: string; password: string }) => {
    loading.value = true;
    authError.value = null;

    try {
      const response = await $fetch<EmployeeAuthResponse>(
        `${apiBaseUrl}/api/employee/login`,
        {
          method: "POST",
          body: {
            ...payload,
            hostname: getCurrentHostname(),
          },
        },
      );

      token.value = response.data?.token || null;
      employee.value = response.data?.employee || null;
      return response;
    } catch (error: any) {
      authError.value =
        error?.data?.message ||
        error?.data?.errors?.email?.[0] ||
        "Unable to log in.";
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
      const response = await $fetch<EmployeeAuthResponse>(
        `${apiBaseUrl}/api/employee/me`,
        {
          headers: authHeaders(),
        },
      );

      employee.value = response.data?.employee || null;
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

    const response = await $fetch<EmployeeAuthResponse>(
      `${apiBaseUrl}/api/employee/dashboard`,
      {
        headers: authHeaders(),
      },
    );

    employee.value = response.data?.employee || employee.value;
    dashboardStats.value = response.data?.stats || null;
    portalInfo.value = response.data?.portal || null;

    return response.data;
  };

  const logout = async () => {
    try {
      if (token.value) {
        await $fetch(`${apiBaseUrl}/api/employee/logout`, {
          method: "POST",
          headers: authHeaders(),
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
    portalInfo: computed(() => portalInfo.value),
    loading: computed(() => loading.value),
    authError: computed(() => authError.value),
    getCurrentHostname,
    register,
    login,
    fetchEmployee,
    fetchDashboard,
    logout,
    clearSession,
  };
};
