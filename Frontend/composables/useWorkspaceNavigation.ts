export interface WorkspaceLinkItem {
  label: string;
  short: string;
  to: string;
}

const EMPLOYEE_ONLY_PATHS = [
  '/employee/dashboard',
  '/employee/profile',
  '/employee/resume-builder',
  '/employee/resume-sharing',
  '/employee/subscription',
  '/employee/onboarding-resume',
];

export const isEmployeeWorkspacePath = (
  path: string,
  hasEmployeeSession = false,
  hasEmployerSession = false,
): boolean => {
  if (!path) return false;
  if (EMPLOYEE_ONLY_PATHS.some((prefix) => path === prefix || path.startsWith(`${prefix}/`))) {
    return true;
  }
  if (path === '/chat' && hasEmployeeSession && !hasEmployerSession) {
    return true;
  }
  return false;
};

export const isEmployerWorkspacePath = (path: string, hasEmployerSession = false): boolean => {
  if (!path) return false;
  if (
    path.startsWith('/employer/') &&
    !path.startsWith('/employer/login') &&
    !path.startsWith('/employer/register') &&
    !path.startsWith('/employer/oauth-callback')
  ) {
    return true;
  }
  if (path === '/chat' && hasEmployerSession) {
    return true;
  }
  return false;
};

export const getEmployeeWorkspaceLinks = (
  employee?: {
    public_slug?: string | null;
    is_public_profile?: boolean | null;
  } | null,
): WorkspaceLinkItem[] => {
  const links: WorkspaceLinkItem[] = [
    { label: 'Overview', short: 'OV', to: '/employee/dashboard' },
    { label: 'My Profile', short: 'PR', to: '/employee/profile' },
    { label: 'Resume Builder', short: 'RB', to: '/employee/resume-builder' },
    { label: 'Resume Sharing & Privacy', short: 'RS', to: '/employee/resume-sharing' },
    { label: 'Subscription & Billing', short: 'SB', to: '/employee/subscription' },
    { label: 'Browse Jobs', short: 'JB', to: '/jobs' },
    { label: 'Messages', short: 'CH', to: '/chat' },
  ];
  if (employee?.public_slug && employee?.is_public_profile) {
    links.push({ label: 'Public @Profile', short: '@', to: `/@${employee.public_slug}` });
  }
  return links;
};

export const getEmployerWorkspaceLinks = (
  employer?: {
    parent_employer_id?: number | null;
  } | null,
): WorkspaceLinkItem[] => {
  const links: WorkspaceLinkItem[] = [
    { label: 'Overview', short: 'OV', to: '/employer/dashboard' },
    { label: 'My Jobs', short: 'JB', to: '/employer/jobs' },
    { label: '+ Post Job', short: '+', to: '/employer/jobs/create' },
    { label: 'Applicants (ATS)', short: 'AT', to: '/employer/candidates' },
    { label: 'Talent Search', short: 'TS', to: '/employer/talent-search' },
    { label: 'Messages', short: 'CH', to: '/chat' },
    { label: 'Company Profile', short: 'CP', to: '/employer/profile' },
  ];
  if (!employer?.parent_employer_id) {
    links.splice(5, 0, { label: 'Team', short: 'TM', to: '/employer/team' });
  }
  return links;
};

export const isWorkspaceLinkActive = (routePath: string, targetPath: string): boolean => {
  if (
    targetPath === '/employer/jobs' &&
    routePath.startsWith('/employer/jobs/') &&
    routePath.endsWith('/edit')
  ) {
    return true;
  }
  return routePath === targetPath;
};
