import { computed } from 'vue';
import { getCurrentHostname, portalFetch } from '~/utils/api';

export interface PortalHiringCompany {
  id: number;
  company_name: string;
  logo_url?: string | null;
  company_type?: string | null;
  industry?: { id?: number; name?: string } | null;
  description?: string | null;
  location?: string | null;
  is_verified?: boolean;
  active_jobs_count?: number;
}

export const usePortalCompanies = (limit = 6) => {
  const hostname = getCurrentHostname();
  const stateKey = `portal-featured-companies-${hostname}-${limit}`;

  const { data, pending, error, refresh } = useAsyncData<PortalHiringCompany[]>(
    stateKey,
    async () => {
      try {
        const res = await portalFetch<any>('/api/portal/companies', {
          query: { per_page: limit },
        });
        const items = res?.data?.data ?? res?.data ?? [];
        return Array.isArray(items) ? items.slice(0, limit) : [];
      } catch {
        return [];
      }
    },
    { server: true, lazy: false },
  );

  const companies = computed(() => data.value || []);

  return {
    companies,
    pending,
    error,
    refresh,
  };
};
