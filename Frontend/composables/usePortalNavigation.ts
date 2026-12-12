import { computed } from 'vue';
import { usePermissions } from '~/composables/usePermissions';

export interface NavLinkItem {
  label: string;
  to: string;
}

export interface SocialLinkItem {
  key: 'facebook' | 'twitter' | 'linkedin' | 'youtube';
  label: string;
  url: string;
}

export const usePortalNavigation = () => {
  const { themeConfig, company } = useThemeConfig();
  const { hasFeature } = usePermissions();
  const { token: employeeToken, employee, logout: logoutEmployee } = useEmployeeAuth();
  const { token: employerToken, employer, logout: logoutEmployer } = useEmployerAuth();
  const { token: referralToken, partner, logout: logoutReferral } = useReferralAuth();

  const tenantSettings = computed(() => themeConfig.value?.tenant_settings || {});
  const headerConfig = computed(() => tenantSettings.value.header_config || {});
  const footerConfig = computed(() => tenantSettings.value.footer_config || {});

  const companyName = computed(() => company.value?.name || 'Job Portal');
  const companyLogoUrl = computed(() => company.value?.logo_url || null);
  const companyLogoSize = computed<'small' | 'medium' | 'large'>(() => {
    const size = tenantSettings.value.logo_size;
    return size === 'small' || size === 'large' ? size : 'medium';
  });
  const companyEmail = computed(() => company.value?.company_email || '');
  const companyWebsite = computed(() => company.value?.website || '');

  const isHyperlocalEnabled = computed(() => {
    const mode = company.value?.portal_mode || 'corporate_erp';
    return mode === 'hyperlocal_services' || mode === 'hybrid';
  });

  const showEmployerMenu = computed(() => headerConfig.value.show_employer_menu !== false);
  const showReferralMenu = computed(
    () => headerConfig.value.show_referral_menu !== false && hasFeature('referral_system'),
  );
  const isStickyHeader = computed(() => headerConfig.value.sticky_header !== false);
  const footerTagline = computed(
    () =>
      footerConfig.value.tagline ||
      'Your trusted partner in finding career opportunities and hiring verified talent.',
  );

  const navPages = computed(() => {
    const pages = tenantSettings.value.nav_pages || [];
    return Array.isArray(pages) ? pages : [];
  });

  const primaryNavLinks = computed<NavLinkItem[]>(() => {
    const links: NavLinkItem[] = [
      { label: 'Home', to: '/' },
      { label: 'Jobs', to: '/jobs' },
      { label: 'Companies', to: '/companies' },
    ];

    if (isHyperlocalEnabled.value && hasFeature('hyperlocal_services')) {
      links.push({ label: 'Home Services', to: '/services' });
    }
    if (hasFeature('blogs')) {
      links.push({ label: 'Blog', to: '/blog' });
    }
    if (hasFeature('pricing_list')) {
      links.push({ label: 'Pricing', to: '/pricing' });
    }
    if (hasFeature('resume_writing_service')) {
      links.push({ label: 'Resume Services', to: '/resume-services' });
    }

    links.push({ label: 'About', to: '/about' });
    links.push({ label: 'Contact', to: '/contact' });

    for (const p of navPages.value) {
      if (p.show_in_header && p.slug) {
        links.push({ label: p.title, to: `/pages/${p.slug}` });
      }
    }

    return links;
  });

  const categoryNavLinks = computed<NavLinkItem[]>(() => {
    const links: NavLinkItem[] = [
      { label: 'Browse All Jobs', to: '/jobs' },
      { label: 'Remote Jobs', to: '/jobs?work_mode=remote' },
      { label: 'Full Time', to: '/jobs?employment_type=full_time' },
      { label: 'Part Time', to: '/jobs?employment_type=part_time' },
      { label: 'Companies', to: '/companies' },
    ];
    if (hasFeature('blogs')) {
      links.push({ label: 'Career Guides', to: '/blog' });
    }
    return links;
  });

  const footerQuickLinks = computed<NavLinkItem[]>(() => {
    const links: NavLinkItem[] = [
      { label: 'Browse Jobs', to: '/jobs' },
      { label: 'Companies', to: '/companies' },
      { label: 'About Us', to: '/about' },
      { label: 'Contact Support', to: '/contact' },
    ];
    if (hasFeature('blogs')) {
      links.push({ label: 'Career Blog', to: '/blog' });
    }
    if (hasFeature('resume_writing_service')) {
      links.push({ label: 'Resume Services', to: '/resume-services' });
    }
    for (const p of navPages.value) {
      if (p.show_in_footer && p.slug) {
        links.push({ label: p.title, to: `/pages/${p.slug}` });
      }
    }
    return links;
  });

  const footerEmployerLinks = computed<NavLinkItem[]>(() => {
    const links: NavLinkItem[] = [];
    if (showEmployerMenu.value) {
      links.push(
        { label: 'Employer Login', to: '/employer/login' },
        { label: 'Employer Register', to: '/employer/register' },
        { label: 'Post a Job', to: '/employer/jobs/create' },
      );
    }
    if (hasFeature('pricing_list')) {
      links.push({ label: 'Pricing Plans', to: '/pricing' });
    }
    if (showReferralMenu.value) {
      links.push({ label: 'Referral Partners', to: '/referral/login' });
    }
    return links;
  });

  const socialLinks = computed<SocialLinkItem[]>(() => {
    const raw = company.value?.social_media_links || {};
    const catalog: Array<{ key: SocialLinkItem['key']; label: string }> = [
      { key: 'facebook', label: 'Facebook' },
      { key: 'twitter', label: 'Twitter' },
      { key: 'linkedin', label: 'LinkedIn' },
      { key: 'youtube', label: 'YouTube' },
    ];

    return catalog
      .map((item) => {
        const val = typeof raw[item.key] === 'string' ? raw[item.key]?.trim() : '';
        if (!val) return null;
        const url =
          val.startsWith('http://') || val.startsWith('https://') ? val : `https://${val}`;
        return { key: item.key, label: item.label, url };
      })
      .filter((x): x is SocialLinkItem => x !== null);
  });

  const activeSession = computed(() => {
    if (employerToken.value) {
      return {
        isLoggedIn: true,
        persona: 'employer' as const,
        name: employer.value?.fullname || 'Employer Account',
        email: employer.value?.email || '',
        dashboardPath: '/employer/dashboard',
        profilePath: '/employer/profile',
      };
    }

    if (employeeToken.value) {
      return {
        isLoggedIn: true,
        persona: 'employee' as const,
        name: employee.value?.fullname || 'Candidate Account',
        email: employee.value?.email || '',
        dashboardPath: '/employee/dashboard',
        profilePath: '/employee/profile',
      };
    }

    if (referralToken.value) {
      return {
        isLoggedIn: true,
        persona: 'referral' as const,
        name: partner.value?.name || partner.value?.fullname || 'Referral Partner',
        email: partner.value?.email || '',
        dashboardPath: '/referral/dashboard',
        profilePath: '/referral/links',
      };
    }

    return {
      isLoggedIn: false,
      persona: null,
      name: '',
      email: '',
      dashboardPath: '/employee/login',
      profilePath: '/employee/login',
    };
  });

  const handleLogout = async () => {
    if (employerToken.value) {
      await logoutEmployer();
      await navigateTo('/employer/login');
      return;
    }

    if (employeeToken.value) {
      await logoutEmployee();
      await navigateTo('/employee/login');
      return;
    }

    if (referralToken.value) {
      await logoutReferral();
      await navigateTo('/referral/login');
    }
  };

  return {
    companyName,
    companyLogoUrl,
    companyLogoSize,
    companyEmail,
    companyWebsite,
    showEmployerMenu,
    showReferralMenu,
    isStickyHeader,
    footerTagline,
    primaryNavLinks,
    categoryNavLinks,
    footerQuickLinks,
    footerEmployerLinks,
    socialLinks,
    activeSession,
    handleLogout,
  };
};
