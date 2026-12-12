import { computed, toValue, type MaybeRefOrGetter } from 'vue';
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

export const usePortalCompanies = (limit: MaybeRefOrGetter<number> = 6) => {
  const hostname = getCurrentHostname();
  const resolvedLimit = computed(() => {
    const raw = Number(toValue(limit));
    return Number.isFinite(raw) && raw > 0 ? Math.min(24, Math.round(raw)) : 6;
  });
  const stateKey = `portal-featured-companies-${hostname}`;

  const { data, pending, error, refresh } = useAsyncData<PortalHiringCompany[]>(
    stateKey,
    async () => {
      try {
        const res = await portalFetch<any>('/api/portal/companies', {
          query: { per_page: resolvedLimit.value },
        });
        const items = res?.data?.data ?? res?.data ?? [];
        return Array.isArray(items) ? items.slice(0, resolvedLimit.value) : [];
      } catch {
        return [];
      }
    },
    { server: true, lazy: false, watch: [resolvedLimit] },
  );

  const companies = computed(() => (data.value || []).slice(0, resolvedLimit.value));

  return {
    companies,
    pending,
    error,
    refresh,
  };
};
