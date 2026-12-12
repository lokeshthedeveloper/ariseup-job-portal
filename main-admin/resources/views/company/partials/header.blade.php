@php
    $headerCompany = \App\Services\CompanyPortalContext::company();
    $headerActor = \App\Services\CompanyPortalContext::user();
    $actorDisplayName = $headerActor->name ?? $headerActor->contact_name ?? $headerCompany->name ?? 'User';
    $actorEmail = $headerActor->email ?? $headerCompany->email ?? '';

    $primaryDomainHost = null;
    $unverifiedDomainsCount = 0;
    $pendingCandidatesCount = 0;
    $recentHeaderLogs = collect();

    if ($headerCompany) {
        $primaryDomainHost = $headerCompany->domains()
            ->where('status', 'active')
            ->orderByDesc('is_primary')
            ->value('domain')
            ?: $headerCompany->subdomain;

        $unverifiedDomainsCount = $headerCompany->domains()->where('is_verified', false)->count();
        $pendingCandidatesCount = \App\Models\CompanyEmployee::where('company_id', $headerCompany->id)
            ->where('approval_status', \App\Models\CompanyEmployee::APPROVAL_PENDING)
            ->count();
        $recentHeaderLogs = \App\Models\ActivityLog::where('company_id', $headerCompany->id)
            ->latest('id')
            ->limit(4)
            ->get();
    }

    $portalUrl = null;
    if ($primaryDomainHost) {
        if (str_starts_with($primaryDomainHost, 'http')) {
            $portalUrl = $primaryDomainHost;
        } else {
            $frontendUrl = (string) config('app.frontend_url', 'http://localhost');
            $scheme = parse_url($frontendUrl, PHP_URL_SCHEME) ?: request()->getScheme();
            $port = parse_url($frontendUrl, PHP_URL_PORT);
            $portalUrl = $scheme . '://' . $primaryDomainHost . ($port ? ':' . $port : '');
        }
    }

    $alertItems = [];
    if ($headerCompany && $headerCompany->approval_status !== 'approved') {
        $alertItems[] = [
            'title' => 'Portal Status: ' . ucfirst($headerCompany->approval_status),
            'sub' => 'Awaiting platform activation',
            'url' => route('company.dashboard'),
            'tone' => 'warning',
        ];
    }
    if ($pendingCandidatesCount > 0 && \Illuminate\Support\Facades\Blade::check('canFeature', 'employee_management.view')) {
        $alertItems[] = [
            'title' => $pendingCandidatesCount . ' Pending Candidate Approval' . ($pendingCandidatesCount > 1 ? 's' : ''),
            'sub' => 'Review new registrations',
            'url' => route('company.employees.index', ['approval_status' => 'pending']),
            'tone' => 'indigo',
        ];
    }
    if ($unverifiedDomainsCount > 0 && \Illuminate\Support\Facades\Blade::check('canFeature', 'domain_settings.view')) {
        $alertItems[] = [
            'title' => $unverifiedDomainsCount . ' Domain' . ($unverifiedDomainsCount > 1 ? 's' : '') . ' Pending DNS',
            'sub' => 'Verify DNS configuration',
            'url' => route('company.domains.index'),
            'tone' => 'info',
        ];
    }
    $notifCount = count($alertItems);
@endphp

<header class="cp-topbar">
    <div class="cp-topbar-left">
        <button id="cpSidebarToggle" type="button" class="cp-mobile-toggle" aria-label="Open navigation" aria-controls="cpSidebar" aria-expanded="false">
            <i class="bi bi-list fs-5"></i>
        </button>

        <span class="cp-topbar-domain" title="{{ $primaryDomainHost ?? 'No primary domain assigned' }}">
            <span class="cp-status-dot bg-{{ $headerCompany?->approval_status === 'approved' ? 'success' : 'warning' }}"></span>
            <span class="text-truncate">{{ $primaryDomainHost ?? ($headerCompany?->name ?? 'Company Portal') }}</span>
        </span>
    </div>

    <div class="cp-topbar-right">
        @canFeature('job_posting.create')
            <a href="{{ route('company.jobs.create') }}" class="btn btn-primary btn-sm d-none d-sm-inline-flex">
                <i class="bi bi-plus-lg"></i>
                <span>Post Job</span>
            </a>
        @endcanFeature

        @if($portalUrl)
            <a href="{{ $portalUrl }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-box-arrow-up-right"></i>
                <span class="d-none d-md-inline">View Portal</span>
            </a>
        @endif

        <!-- Notifications Dropdown -->
        <div class="dropdown">
            <button type="button" class="cp-icon-btn" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Workspace Notifications">
                <i class="bi bi-bell"></i>
                @if($notifCount > 0)
                    <span class="cp-notif-badge">{{ $notifCount }}</span>
                @endif
            </button>
            <div class="dropdown-menu dropdown-menu-end cp-notif-menu">
                <div class="px-3 py-2 border-bottom d-flex justify-content-between align-items-center">
                    <span class="fw-bold small text-dark">Workspace Alerts</span>
                    @if($notifCount > 0)
                        <span class="badge cp-badge-soft-indigo">{{ $notifCount }} pending</span>
                    @endif
                </div>

                @forelse($alertItems as $item)
                    <a href="{{ $item['url'] }}" class="dropdown-item flex-column align-items-start gap-0 py-2">
                        <span class="fw-semibold text-dark small">{{ $item['title'] }}</span>
                        <span class="text-muted" style="font-size: 11.5px;">{{ $item['sub'] }}</span>
                    </a>
                @empty
                    <div class="px-3 py-2 text-muted small">All workspace checks are clear.</div>
                @endforelse

                @if($recentHeaderLogs->isNotEmpty())
                    <div class="px-3 py-1 border-top mt-1">
                        <span class="text-uppercase text-muted fw-bold" style="font-size: 10.5px;">Recent Activity</span>
                    </div>
                    @foreach($recentHeaderLogs as $log)
                        <div class="px-3 py-1.5 d-flex justify-content-between align-items-center gap-2" style="font-size: 12px;">
                            <span class="text-truncate text-secondary">{{ str_replace('.', ' · ', $log->action) }}</span>
                            <span class="text-muted shrink-0" style="font-size: 11px;">{{ $log->created_at?->diffForHumans(null, true, true) }}</span>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>

        <!-- Account Profile Dropdown -->
        <div class="dropdown">
            <button type="button" class="cp-profile-trigger" data-bs-toggle="dropdown" aria-expanded="false">
                <img src="{{ $headerCompany && $headerCompany->logo_url ? $headerCompany->logo_url : asset('company-assets/img/user-1.png') }}" alt="{{ $actorDisplayName }}">
                <span class="cp-profile-trigger-name">{{ $actorDisplayName }}</span>
                <i class="bi bi-chevron-down text-muted" style="font-size: 11px;"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li class="px-3 py-2 border-bottom mb-1">
                    <div class="fw-semibold text-dark text-truncate" style="font-size: 13.5px;">{{ $actorDisplayName }}</div>
                    @if($actorEmail)
                        <div class="text-muted text-truncate" style="font-size: 12px;">{{ $actorEmail }}</div>
                    @endif
                </li>
                <li>
                    <a href="{{ route('company.dashboard') }}" class="dropdown-item">
                        <i class="bi bi-speedometer2 text-muted"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                @canFeature('company_profile.view')
                <li>
                    <a href="{{ route('company.profile') }}" class="dropdown-item">
                        <i class="bi bi-building text-muted"></i>
                        <span>Company Profile</span>
                    </a>
                </li>
                @endcanFeature
                @canFeature('domain_settings.view')
                <li>
                    <a href="{{ route('company.domains.index') }}" class="dropdown-item">
                        <i class="bi bi-globe text-muted"></i>
                        <span>Domains &amp; DNS</span>
                    </a>
                </li>
                @endcanFeature
                @canFeature('tenant_subscriptions.view_plans')
                <li>
                    <a href="{{ route('company.subscription.index') }}" class="dropdown-item">
                        <i class="bi bi-credit-card text-muted"></i>
                        <span>Subscription &amp; Billing</span>
                    </a>
                </li>
                @endcanFeature
                <li><hr class="dropdown-divider my-1"></li>
                <li>
                    <form action="{{ route('company.logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="dropdown-item text-danger">
                            <i class="bi bi-box-arrow-right"></i>
                            <span>Log Out</span>
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
