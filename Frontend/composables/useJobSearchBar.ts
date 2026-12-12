import { computed, ref } from 'vue';
import { getCurrentHostname, portalFetch } from '~/utils/api';

export interface JobQuickFilter {
  label: string;
  to: string;
}

export const useJobSearchBar = () => {
  const searchQuery = ref('');
  const locationQuery = ref('');
  const workMode = ref('');
  const employmentType = ref('');

  const quickFilters: JobQuickFilter[] = [
    { label: 'Remote', to: '/jobs?work_mode=remote' },
    { label: 'Full Time', to: '/jobs?employment_type=full_time' },
    { label: 'Part Time', to: '/jobs?employment_type=part_time' },
    { label: 'Contract', to: '/jobs?employment_type=contract' },
    { label: 'Browse All', to: '/jobs' },
  ];

  const handleSearch = async () => {
    const query: Record<string, string> = {};
    if (searchQuery.value.trim()) query.q = searchQuery.value.trim();
    if (locationQuery.value.trim()) query.l = locationQuery.value.trim();
    if (workMode.value) query.work_mode = workMode.value;
    if (employmentType.value) query.employment_type = employmentType.value;
    await navigateTo({ path: '/jobs', query });
  };

  return {
    searchQuery,
    locationQuery,
    workMode,
    employmentType,
    quickFilters,
    handleSearch,
  };
};

export interface PortalIndustryCategory {
  id: number;
  name: string;
  active_jobs_count: number;
}

export interface PortalPublicSummary {
  active_jobs_count: number;
  hiring_companies_count: number;
  industries: PortalIndustryCategory[];
  employment_types: string[];
  work_modes: string[];
}

export const usePortalPublicSummary = () => {
  const hostname = getCurrentHostname();
  const stateKey = `portal-public-summary-${hostname}`;

  const { data } = useAsyncData<PortalPublicSummary>(
    stateKey,
    async () => {
      try {
        const [jobsRes, compRes] = await Promise.all([
          portalFetch<any>('/api/portal/jobs', { query: { per_page: 1 } }).catch(() => null),
          portalFetch<any>('/api/portal/companies', { query: { per_page: 1 } }).catch(() => null),
        ]);
        const jobsTotal = Number(
          jobsRes?.data?.total ?? (Array.isArray(jobsRes?.data) ? jobsRes.data.length : 0),
        );
        const companiesTotal = Number(
          compRes?.data?.total ?? (Array.isArray(compRes?.data) ? compRes.data.length : 0),
        );
        const rawIndustries = Array.isArray(jobsRes?.facets?.industries)
          ? jobsRes.facets.industries
          : [];
        const industries: PortalIndustryCategory[] = rawIndustries
          .map((item: any) => ({
            id: Number(item.id),
            name: String(item.name || ''),
            active_jobs_count: Number(item.active_jobs_count || 0),
          }))
          .filter((item: PortalIndustryCategory) => item.id > 0 && item.name)
          .sort(
            (a: PortalIndustryCategory, b: PortalIndustryCategory) =>
              b.active_jobs_count - a.active_jobs_count || a.name.localeCompare(b.name),
          );

        const rawTypes = Array.isArray(jobsRes?.facets?.employment_types)
          ? jobsRes.facets.employment_types
          : ['full_time', 'part_time', 'contract', 'internship', 'freelance'];
        const rawModes = Array.isArray(jobsRes?.facets?.work_modes)
          ? jobsRes.facets.work_modes
          : ['remote', 'hybrid', 'onsite'];

        return {
          active_jobs_count: Number.isFinite(jobsTotal) ? jobsTotal : 0,
          hiring_companies_count: Number.isFinite(companiesTotal) ? companiesTotal : 0,
          industries,
          employment_types: rawTypes.map((v: any) => String(v)).filter(Boolean),
          work_modes: rawModes.map((v: any) => String(v)).filter(Boolean),
        };
      } catch {
        return {
          active_jobs_count: 0,
          hiring_companies_count: 0,
          industries: [],
          employment_types: ['full_time', 'part_time', 'contract', 'internship', 'freelance'],
          work_modes: ['remote', 'hybrid', 'onsite'],
        };
      }
    },
    { server: true, lazy: true },
  );

  const activeJobsCount = computed(() => data.value?.active_jobs_count ?? 0);
  const hiringCompaniesCount = computed(() => data.value?.hiring_companies_count ?? 0);
  const topIndustries = computed(() => (data.value?.industries || []).slice(0, 10));
  const employmentTypes = computed(
    () =>
      data.value?.employment_types || [
        'full_time',
        'part_time',
        'contract',
        'internship',
        'freelance',
      ],
  );
  const workModes = computed(() => data.value?.work_modes || ['remote', 'hybrid', 'onsite']);

  return {
    activeJobsCount,
    hiringCompaniesCount,
    topIndustries,
    employmentTypes,
    workModes,
  };
};
