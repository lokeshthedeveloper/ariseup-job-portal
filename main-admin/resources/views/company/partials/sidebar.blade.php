@php
    $authCompany = \App\Services\CompanyPortalContext::company();
    $authActor = \App\Services\CompanyPortalContext::user();
    $cityLabel = $authCompany?->city;
    if ($cityLabel && is_numeric($cityLabel)) {
        $cityLabel = \App\Models\City::whereKey((int) $cityLabel)->value('name') ?: null;
    }
    $companyTitle = $authCompany->name ?? $authCompany->contact_name ?? 'Company Portal';
    $companyTypeLabel = ucfirst($authCompany->company_type ?? 'Company');
    $subtitleLabel = $cityLabel ?: ($authCompany->subdomain ?: $companyTypeLabel);
@endphp

<aside id="cpSidebar" class="cp-sidebar" aria-label="Company Portal Navigation">
    <div class="cp-sidebar-brand">
        <a href="{{ route('company.dashboard') }}" class="cp-brand-link">
            <span class="cp-brand-mark">
                @if($authCompany && $authCompany->logo_url)
                    <img src="{{ $authCompany->logo_url }}" alt="{{ $companyTitle }}">
                @else
                    {{ strtoupper(substr($companyTitle, 0, 2)) }}
                @endif
            </span>
            <span class="cp-brand-text">
                <span class="cp-brand-name">{{ config('app.name', 'JobPortal') }}</span>
                <span class="cp-brand-sub">Company Workspace</span>
            </span>
        </a>
        <button id="cpSidebarClose" type="button" class="cp-sidebar-close" aria-label="Close navigation">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <!-- <div class="cp-sidebar-workspace">
        @canFeature('company_profile.view')
            <a href="{{ route('company.profile') }}" class="cp-workspace-card">
        @else
            <div class="cp-workspace-card">
        @endcanFeature
            @if ($authCompany && $authCompany->logo_url)
                <img src="{{ $authCompany->logo_url }}" class="cp-workspace-avatar" alt="{{ $companyTitle }}">
            @else
                <span class="cp-workspace-avatar d-inline-flex align-items-center justify-content-center fw-bold text-primary" style="background: var(--cp-accent-soft);">
                    {{ strtoupper(substr($companyTitle, 0, 1)) }}
                </span>
            @endif
            <div class="cp-workspace-meta">
                <div class="cp-workspace-title">{{ $companyTitle }}</div>
                <div class="cp-workspace-badge">
                    <span class="cp-status-dot bg-{{ ($authCompany?->approval_status === 'approved') ? 'success' : 'warning' }}"></span>
                    <span class="text-truncate">{{ $subtitleLabel }}</span>
                </div>
            </div>
        @canFeature('company_profile.view')
            </a>
        @else
            </div>
        @endcanFeature
    </div> -->

    <nav class="cp-sidebar-nav">
        <div class="cp-nav-group">
            <div class="cp-nav-group-label">Overview</div>
            <ul class="cp-nav-list">
                <li>
                    <a href="{{ route('company.dashboard') }}"
                        class="cp-nav-link {{ request()->routeIs('company.dashboard') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-gauge-high"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                @canFeature('company_dashboard.view')
                <li>
                    <a href="{{ route('company.analytics.index') }}"
                        class="cp-nav-link {{ request()->routeIs('company.analytics.*') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-chart-line"></i>
                        <span>Analytics &amp; Revenue</span>
                    </a>
                </li>
                @endcanFeature
            </ul>
        </div>

        @if(
            \Illuminate\Support\Facades\Blade::check('canFeature', 'employer_management.view') ||
            \Illuminate\Support\Facades\Blade::check('canFeature', 'job_posting.view') ||
            \Illuminate\Support\Facades\Blade::check('canFeature', 'ats_pipeline.view')
        )
        <div class="cp-nav-group">
            <div class="cp-nav-group-label">Recruitment &amp; ATS</div>
            <ul class="cp-nav-list">
                @canFeature('employer_management.view')
                <li>
                    <a href="{{ route('company.employers.index') }}"
                        class="cp-nav-link {{ request()->routeIs('company.employers.*') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-building"></i>
                        <span>Employers</span>
                    </a>
                </li>
                @endcanFeature
                @canFeature('job_posting.view')
                <li>
                    <a href="{{ route('company.jobs.index') }}"
                        class="cp-nav-link {{ request()->routeIs('company.jobs.*') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-briefcase"></i>
                        <span>Job Postings</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('company.engagements.index') }}"
                        class="cp-nav-link {{ request()->routeIs('company.engagements.*') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-handshake-angle"></i>
                        <span>Hiring Engagements</span>
                    </a>
                </li>
                @endcanFeature
                @canFeature('ats_pipeline.view')
                <li>
                    <a href="{{ route('company.applications.index') }}"
                        class="cp-nav-link {{ request()->routeIs('company.applications.*') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-layer-group"></i>
                        <span>Applications (ATS)</span>
                    </a>
                </li>
                @endcanFeature
            </ul>
        </div>
        @endif

        @canFeature('employee_management.view')
        <div class="cp-nav-group">
            <div class="cp-nav-group-label">Talent &amp; Candidates</div>
            <ul class="cp-nav-list">
                <li>
                    <a href="{{ route('company.employees.index') }}"
                        class="cp-nav-link {{ request()->routeIs('company.employees.*') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-user-tie"></i>
                        <span>Candidates</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('company.candidates.search') }}"
                        class="cp-nav-link {{ request()->routeIs('company.candidates.search') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <span>Resume Search &amp; Network</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('company.candidates.discover') }}"
                        class="cp-nav-link {{ request()->routeIs('company.candidates.discover*') || request()->routeIs('company.candidates.permission*') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-user-shield"></i>
                        <span>Discover &amp; Requests</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('company.imports.index') }}"
                        class="cp-nav-link {{ request()->routeIs('company.imports.*') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-file-import"></i>
                        <span>Imports &amp; Exports</span>
                    </a>
                </li>
            </ul>
        </div>
        @endcanFeature

        @if(
            \Illuminate\Support\Facades\Blade::check('canFeature', 'referral_system.view') ||
            \Illuminate\Support\Facades\Blade::check('canFeature', 'communications.manage_templates')
        )
        <div class="cp-nav-group">
            <div class="cp-nav-group-label">Referrals &amp; Growth</div>
            <ul class="cp-nav-list">
                @canFeature('referral_system.view')
                <li>
                    <a href="{{ route('company.referrals.index') }}"
                        class="cp-nav-link {{ request()->routeIs('company.referrals.index') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-handshake"></i>
                        <span>Referral Partners</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('company.referrals.packages') }}"
                        class="cp-nav-link {{ request()->routeIs('company.referrals.packages') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-gift"></i>
                        <span>Packages &amp; Campaigns</span>
                    </a>
                </li>
                @canFeature('referral_payouts.view')
                <li>
                    <a href="{{ route('company.referrals.payouts') }}"
                        class="cp-nav-link {{ request()->routeIs('company.referrals.payouts') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-money-check-dollar"></i>
                        <span>Commissions &amp; Payouts</span>
                    </a>
                </li>
                @endcanFeature
                @endcanFeature
                @canFeature('communications.manage_templates')
                <li>
                    <a href="{{ route('company.communications.index') }}"
                        class="cp-nav-link {{ request()->routeIs('company.communications.*') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-bullhorn"></i>
                        <span>Templates &amp; Broadcasts</span>
                    </a>
                </li>
                @endcanFeature
            </ul>
        </div>
        @endif

        @if(
            \Illuminate\Support\Facades\Blade::check('canFeature', 'theme_branding.view') ||
            \Illuminate\Support\Facades\Blade::check('canFeature', 'domain_settings.view') ||
            \Illuminate\Support\Facades\Blade::check('canFeature', 'cms_pages.view') ||
            \Illuminate\Support\Facades\Blade::check('canFeature', 'blogs.view') ||
            \Illuminate\Support\Facades\Blade::check('canFeature', 'pricing_list.view') ||
            \Illuminate\Support\Facades\Blade::check('canFeature', 'resume_writing_service.view')
        )
        <div class="cp-nav-group">
            <div class="cp-nav-group-label">Website &amp; Branding</div>
            <ul class="cp-nav-list">
                @canFeature('theme_branding.view')
                <li>
                    <a href="{{ route('company.theme.index') }}"
                        class="cp-nav-link {{ request()->routeIs('company.theme.*') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-palette"></i>
                        <span>Theme &amp; Layout</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('company.website-builder.index') }}"
                        class="cp-nav-link {{ request()->routeIs('company.website-builder.*') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-wand-magic-sparkles"></i>
                        <span>Website Builder</span>
                    </a>
                </li>
                @endcanFeature
                @canFeature('domain_settings.view')
                <li>
                    <a href="{{ route('company.domains.index') }}"
                        class="cp-nav-link {{ request()->routeIs('company.domains.*') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-globe"></i>
                        <span>Domains &amp; DNS</span>
                    </a>
                </li>
                @endcanFeature
                @canFeature('cms_pages.view')
                <li>
                    <a href="{{ route('company.pages.index') }}"
                        class="cp-nav-link {{ request()->routeIs('company.pages.*') ? 'is-active' : '' }}">
                        <i class="fa-regular fa-file-lines"></i>
                        <span>CMS Pages</span>
                    </a>
                </li>
                @endcanFeature
                @canFeature('blogs.view')
                <li>
                    <a href="{{ route('company.blogs.index') }}"
                        class="cp-nav-link {{ request()->routeIs('company.blogs.*') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-newspaper"></i>
                        <span>Blogs</span>
                    </a>
                </li>
                @endcanFeature
                @canFeature('pricing_list.view')
                <li>
                    <a href="{{ route('company.pricing.index') }}"
                        class="cp-nav-link {{ request()->routeIs('company.pricing.*') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-tags"></i>
                        <span>Pricing Showcase</span>
                    </a>
                </li>
                @endcanFeature
                @canFeature('resume_writing_service.view')
                <li>
                    <a href="{{ route('company.resume-services.index') }}"
                        class="cp-nav-link {{ request()->routeIs('company.resume-services.*') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-file-pen"></i>
                        <span>Resume Services</span>
                    </a>
                </li>
                @endcanFeature
            </ul>
        </div>
        @endif

        <div class="cp-nav-group">
            <div class="cp-nav-group-label">Billing &amp; Workspace</div>
            <ul class="cp-nav-list">
                @canFeature('tenant_subscriptions.view_plans')
                <li>
                    <a href="{{ route('company.subscription.index') }}"
                        class="cp-nav-link {{ request()->routeIs('company.subscription.*') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-credit-card"></i>
                        <span>Subscription &amp; Billing</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('company.wallet.index') }}"
                        class="cp-nav-link {{ request()->routeIs('company.wallet.*') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-wallet"></i>
                        <span>Credit Wallet</span>
                    </a>
                </li>
                @endcanFeature
                @canFeature('company_profile.view')
                <li>
                    <a href="{{ route('company.profile') }}"
                        class="cp-nav-link {{ request()->routeIs('company.profile') ? 'is-active' : '' }}">
                        <i class="fa-regular fa-building"></i>
                        <span>Company Profile</span>
                    </a>
                </li>
                @endcanFeature
                @canFeature('company_rbac.view')
                <li>
                    <a href="{{ route('company.team.index') }}"
                        class="cp-nav-link {{ request()->routeIs('company.team.*') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-users-gear"></i>
                        <span>Staff Team</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('company.roles.index') }}"
                        class="cp-nav-link {{ request()->routeIs('company.roles.*') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-user-shield"></i>
                        <span>Staff Roles</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('company.portal-permissions.index') }}"
                        class="cp-nav-link {{ request()->routeIs('company.portal-permissions.*') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-sliders"></i>
                        <span>Portal Permissions</span>
                    </a>
                </li>
                @endcanFeature
            </ul>
        </div>
    </nav>

    <div class="cp-sidebar-footer">
        <form action="{{ route('company.logout') }}" method="POST">
            @csrf
            <button type="submit" class="cp-logout-btn">
                <i class="fa-solid fa-power-off"></i>
                <span>Log Out</span>
            </button>
        </form>
    </div>
</aside>