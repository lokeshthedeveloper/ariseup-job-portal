<a class="mobNavigation" data-bs-toggle="collapse" href="#MobNav" role="button" aria-expanded="false" aria-controls="MobNav">
    <i class="fas fa-bars mr-2"></i>Dashboard Navigation
</a>
<div class="collapse" id="MobNav">
    <div class="dashboard-nav">
        @php
            $authCompany = \App\Services\CompanyPortalContext::company();
            $authActor = \App\Services\CompanyPortalContext::user();
        @endphp
        <div class="dash-user-blocks pt-5">
            <div class="jbs-grid-usrs-thumb">
                <div class="jbs-grid-yuo">
                    <a href="{{ route('company.profile') }}">
                        <figure>
                            @if ($authCompany && $authCompany->logo_url)
                                <img src="{{ $authCompany->logo_url }}" class="img-fluid circle"
                                    alt="{{ $authCompany->name }}">
                            @else
                                <img src="{{ asset('company-assets/img/l-12.png') }}" class="img-fluid circle"
                                    alt="Company Logo">
                            @endif
                        </figure>
                    </a>
                </div>
            </div>
            <div class="jbs-grid-usrs-caption mb-3">
                <div class="jbs-kioyer">
                    <span class="label text-light bg-main">{{ ucfirst($authCompany->company_type ?? 'Company') }}</span>
                </div>
                <div class="jbs-tiosk">
                    <h4 class="jbs-tiosk-title"><a
                            href="{{ route('company.profile') }}">{{ $authCompany->name ?? $authCompany->contact_name }}</a>
                    </h4>
                    <div class="jbs-tiosk-subtitle">
                        <span><i
                                class="fa-solid fa-location-dot me-2"></i>{{ $authCompany->city ?? $authCompany->location ?? 'Location' }}</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="dashboard-inner">
            <ul data-submenu-title="Main Navigation">
                <li class="{{ request()->routeIs('company.dashboard') ? 'active' : '' }}">
                    <a href="{{ route('company.dashboard') }}"><i class="fa-solid fa-gauge-high me-2"></i>Dashboard</a>
                </li>
                @canFeature('domain_settings.view')
                <li class="{{ request()->routeIs('company.domains.*') ? 'active' : '' }}">
                    <a href="{{ route('company.domains.index') }}"><i class="fa-solid fa-globe me-2"></i>Domains &amp; DNS</a>
                </li>
                @endcanFeature
                @canFeature('theme_branding.view')
                <li class="{{ request()->routeIs('company.theme.*') ? 'active' : '' }}">
                    <a href="{{ route('company.theme.index') }}"><i class="fa-solid fa-palette me-2"></i>Theme &amp; Layout</a>
                </li>
                @endcanFeature
                @canFeature('company_profile.view')
                <li class="{{ request()->routeIs('company.profile') ? 'active' : '' }}">
                    <a href="{{ route('company.profile') }}"><i class="fa-regular fa-user me-2"></i>Company Profile</a>
                </li>
                @endcanFeature
                @canFeature('cms_pages.view')
                <li class="{{ request()->routeIs('company.pages.*') ? 'active' : '' }}">
                    <a href="{{ route('company.pages.index') }}"><i class="fa-regular fa-file-lines me-2"></i>CMS Pages</a>
                </li>
                @endcanFeature
                @canFeature('blogs.view')
                <li class="{{ request()->routeIs('company.blogs.*') ? 'active' : '' }}">
                    <a href="{{ route('company.blogs.index') }}"><i class="fa-solid fa-newspaper me-2"></i>Blogs</a>
                </li>
                @endcanFeature
                @canFeature('pricing_list.view')
                <li class="{{ request()->routeIs('company.pricing.*') ? 'active' : '' }}">
                    <a href="{{ route('company.pricing.index') }}"><i class="fa-solid fa-tags me-2"></i>Pricing Showcase</a>
                </li>
                @endcanFeature
                @canFeature('resume_writing_service.view')
                <li class="{{ request()->routeIs('company.resume-services.*') ? 'active' : '' }}">
                    <a href="{{ route('company.resume-services.index') }}"><i class="fa-solid fa-file-pen me-2"></i>Resume Services</a>
                </li>
                @endcanFeature
                @canFeature('employer_management.view')
                <li class="{{ request()->routeIs('company.employers.*') ? 'active' : '' }}">
                    <a href="{{ route('company.employers.index') }}"><i class="fa-solid fa-building me-2"></i>Employers</a>
                </li>
                @endcanFeature
                @canFeature('job_posting.view')
                <li class="{{ request()->routeIs('company.jobs.*') ? 'active' : '' }}">
                    <a href="{{ route('company.jobs.index') }}"><i class="fa-solid fa-briefcase me-2"></i>Job Postings</a>
                </li>
                <li class="{{ request()->routeIs('company.engagements.*') ? 'active' : '' }}">
                    <a href="{{ route('company.engagements.index') }}"><i class="fa-solid fa-handshake-angle me-2"></i>Hiring Engagements</a>
                </li>
                @endcanFeature
                @canFeature('employee_management.view')
                <li class="{{ request()->routeIs('company.employees.*') ? 'active' : '' }}">
                    <a href="{{ route('company.employees.index') }}"><i class="fa-solid fa-user-tie me-2"></i>Candidates</a>
                </li>
                <li class="{{ request()->routeIs('company.candidates.search') ? 'active' : '' }}">
                    <a href="{{ route('company.candidates.search') }}"><i class="fa-solid fa-magnifying-glass me-2"></i>Resume Search &amp; Network</a>
                </li>
                <li class="{{ request()->routeIs('company.imports.*') ? 'active' : '' }}">
                    <a href="{{ route('company.imports.index') }}"><i class="fa-solid fa-file-import me-2"></i>Imports &amp; Exports</a>
                </li>
                @endcanFeature
                @canFeature('ats_pipeline.view')
                <li class="{{ request()->routeIs('company.applications.*') ? 'active' : '' }}">
                    <a href="{{ route('company.applications.index') }}"><i class="fa-solid fa-layer-group me-2"></i>Applications (ATS)</a>
                </li>
                @endcanFeature
                @canFeature('referral_system.view')
                <li class="{{ request()->routeIs('company.referrals.*') ? 'active' : '' }}">
                    <a href="{{ route('company.referrals.index') }}"><i class="fa-solid fa-handshake me-2"></i>Referral Partners</a>
                </li>
                @endcanFeature
                @canFeature('tenant_subscriptions.view_plans')
                <li class="{{ request()->routeIs('company.subscription.*') ? 'active' : '' }}">
                    <a href="{{ route('company.subscription.index') }}"><i class="fa-solid fa-credit-card me-2"></i>Subscription &amp; Billing</a>
                </li>
                <li class="{{ request()->routeIs('company.wallet.*') ? 'active' : '' }}">
                    <a href="{{ route('company.wallet.index') }}"><i class="fa-solid fa-wallet me-2"></i>Credit Wallet</a>
                </li>
                @endcanFeature
                @canFeature('company_dashboard.view')
                <li class="{{ request()->routeIs('company.analytics.*') ? 'active' : '' }}">
                    <a href="{{ route('company.analytics.index') }}"><i class="fa-solid fa-chart-line me-2"></i>Analytics &amp; Revenue</a>
                </li>
                @endcanFeature
                @canFeature('communications.manage_templates')
                <li class="{{ request()->routeIs('company.communications.*') ? 'active' : '' }}">
                    <a href="{{ route('company.communications.index') }}"><i class="fa-solid fa-bullhorn me-2"></i>Templates &amp; Broadcasts</a>
                </li>
                @endcanFeature
                @canFeature('company_rbac.view')
                <li class="{{ request()->routeIs('company.team.*') ? 'active' : '' }}">
                    <a href="{{ route('company.team.index') }}"><i class="fa-solid fa-users-gear me-2"></i>Staff Team</a>
                </li>
                <li class="{{ request()->routeIs('company.roles.*') ? 'active' : '' }}">
                    <a href="{{ route('company.roles.index') }}"><i class="fa-solid fa-user-shield me-2"></i>Staff Roles</a>
                </li>
                <li class="{{ request()->routeIs('company.portal-permissions.*') ? 'active' : '' }}">
                    <a href="{{ route('company.portal-permissions.index') }}"><i class="fa-solid fa-sliders me-2"></i>Portal Permissions</a>
                </li>
                @endcanFeature
                <li>
                    <a href="{{ route('company.logout') }}"
                        onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                        <i class="fa-solid fa-power-off me-2"></i>Log Out
                    </a>
                    <form id="logout-form" action="{{ route('company.logout') }}" method="POST" class="d-none">
                        @csrf
                    </form>
                </li>
            </ul>
        </div>
    </div>
</div>
