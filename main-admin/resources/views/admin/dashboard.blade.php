@extends('layouts.admin')

@section('title', 'Platform Dashboard')
@section('page-title', 'Platform Command Dashboard')
@section('page-subtitle', 'Monitor multi-tenant portals, SaaS revenue, recruitment activity, and platform operations.')

@section('breadcrumbs')
    <li class="breadcrumb-item active" aria-current="page">Dashboard</li>
@endsection

@section('page-actions')
    <form method="GET" action="{{ route('admin.dashboard') }}" class="d-flex flex-wrap align-items-center gap-2">
        <select name="range" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()" aria-label="Dashboard date range">
            <option value="7d" @selected($range === '7d')>Last 7 Days</option>
            <option value="30d" @selected($range === '30d')>Last 30 Days</option>
            <option value="90d" @selected($range === '90d')>Last 90 Days</option>
            <option value="all" @selected($range === 'all')>All Time</option>
        </select>
    </form>
    @canFeature('admin_dashboard.export')
        <a href="{{ route('admin.dashboard.export') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-download"></i> Export CSV
        </a>
    @endcanFeature
    @canFeature('plans_subscriptions.view')
        <a href="{{ route('admin.plans.index') }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-layers"></i> Manage Plans
        </a>
    @endcanFeature
    @canFeature('company_management.create')
        <a href="{{ route('admin.companies.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg"></i> Add Company
        </a>
    @endcanFeature
@endsection

@section('content')
<!-- Primary KPI Row -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <a href="{{ route('admin.companies.index') }}" class="ap-stat-card">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="ap-stat-label">Total Companies</div>
                    <div class="ap-stat-value text-primary mt-1">{{ number_format($metrics['total_companies']) }}</div>
                </div>
                <span class="ap-stat-icon ap-icon-indigo"><i class="bi bi-building"></i></span>
            </div>
            <div class="d-flex align-items-center justify-content-between gap-2 mt-3 small">
                <span class="text-muted">{{ $metrics['approved_companies'] }} approved &middot; {{ $metrics['pending_companies'] }} pending</span>
                @if($metrics['companies_delta_pct'] !== null)
                    <span class="{{ $metrics['companies_delta_pct'] >= 0 ? 'ap-badge-soft-success' : 'ap-badge-soft-danger' }}">
                        {{ $metrics['companies_delta_pct'] >= 0 ? '+' : '' }}{{ $metrics['companies_delta_pct'] }}%
                    </span>
                @endif
            </div>
        </a>
    </div>

    <div class="col-6 col-xl-3">
        <a href="{{ route('admin.billing.index') }}" class="ap-stat-card">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="ap-stat-label">{{ $range === 'all' ? 'Total Revenue' : 'Period Revenue' }}</div>
                    <div class="ap-stat-value text-success mt-1">
                        INR {{ number_format($range === 'all' ? $metrics['revenue_total'] : $metrics['revenue_period'], 2) }}
                    </div>
                </div>
                <span class="ap-stat-icon ap-icon-emerald"><i class="bi bi-currency-rupee"></i></span>
            </div>
            <div class="d-flex align-items-center justify-content-between gap-2 mt-3 small">
                <span class="text-muted">MTD: INR {{ number_format($metrics['revenue_mtd'], 0) }}</span>
                @if($metrics['revenue_delta_pct'] !== null)
                    <span class="{{ $metrics['revenue_delta_pct'] >= 0 ? 'ap-badge-soft-success' : 'ap-badge-soft-danger' }}">
                        {{ $metrics['revenue_delta_pct'] >= 0 ? '+' : '' }}{{ $metrics['revenue_delta_pct'] }}%
                    </span>
                @endif
            </div>
        </a>
    </div>

    <div class="col-6 col-xl-3">
        <a href="{{ route('admin.monitoring.jobs') }}" class="ap-stat-card">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="ap-stat-label">Active Jobs / Applications</div>
                    <div class="ap-stat-value mt-1">{{ number_format($metrics['active_jobs']) }} / {{ number_format($metrics['total_applications']) }}</div>
                </div>
                <span class="ap-stat-icon ap-icon-sky"><i class="bi bi-briefcase"></i></span>
            </div>
            <div class="d-flex align-items-center justify-content-between gap-2 mt-3 small">
                <span class="text-muted">{{ number_format($metrics['total_jobs']) }} total jobs posted</span>
                @if($metrics['applications_delta_pct'] !== null)
                    <span class="{{ $metrics['applications_delta_pct'] >= 0 ? 'ap-badge-soft-success' : 'ap-badge-soft-danger' }}">
                        {{ $metrics['applications_delta_pct'] >= 0 ? '+' : '' }}{{ $metrics['applications_delta_pct'] }}%
                    </span>
                @endif
            </div>
        </a>
    </div>

    <div class="col-6 col-xl-3">
        <a href="{{ route('admin.monitoring.employees') }}" class="ap-stat-card">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="ap-stat-label">Network Actors</div>
                    <div class="ap-stat-value mt-1">{{ number_format($metrics['total_employers'] + $metrics['total_employees']) }}</div>
                </div>
                <span class="ap-stat-icon ap-icon-amber"><i class="bi bi-people"></i></span>
            </div>
            <div class="mt-3 small text-muted">
                {{ number_format($metrics['total_employers']) }} employers &middot; {{ number_format($metrics['total_employees']) }} candidates &middot; {{ number_format($metrics['total_referrals']) }} referrals
            </div>
        </a>
    </div>
</div>

<!-- Secondary Operational Tiles -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <a href="{{ route('admin.wallets.index') }}" class="ap-stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="ap-stat-label">Platform Wallet Credits</div>
                    <div class="fs-4 fw-bold text-primary mt-1">{{ number_format($metrics['wallet_resume_credits']) }}</div>
                </div>
                <i class="bi bi-wallet2 text-primary fs-4"></i>
            </div>
            <div class="small text-primary mt-2 fw-medium">Manage Wallets &rarr;</div>
        </a>
    </div>
    <div class="col-6 col-xl-3">
        <a href="{{ route('admin.rewards.index') }}" class="ap-stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="ap-stat-label">Resume Unlocks</div>
                    <div class="fs-4 fw-bold mt-1">{{ number_format($metrics['resume_unlocks_total']) }}</div>
                </div>
                <i class="bi bi-unlock text-muted fs-4"></i>
            </div>
            <div class="small text-primary mt-2 fw-medium">Reward Rules &rarr;</div>
        </a>
    </div>
    <div class="col-6 col-xl-3">
        <a href="{{ route('admin.engagements.index') }}" class="ap-stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="ap-stat-label">Active Engagements</div>
                    <div class="fs-4 fw-bold mt-1">{{ number_format($metrics['active_engagements']) }}</div>
                </div>
                <i class="bi bi-briefcase-fill text-muted fs-4"></i>
            </div>
            <div class="small text-primary mt-2 fw-medium">Engagement Models &rarr;</div>
        </a>
    </div>
    <div class="col-6 col-xl-3">
        <a href="{{ route('admin.referral-plans.index') }}" class="ap-stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="ap-stat-label">Referral Campaigns</div>
                    <div class="fs-4 fw-bold mt-1">{{ number_format($metrics['active_referral_campaigns']) }}</div>
                </div>
                <i class="bi bi-diagram-3 text-muted fs-4"></i>
            </div>
            <div class="small text-primary mt-2 fw-medium">Partner Plans &rarr;</div>
        </a>
    </div>
</div>

<!-- Analytics Charts Row -->
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h5>Revenue &amp; Portal Growth Trend</h5>
                    <small class="text-muted">Actual paid transactions, new companies, and candidate applications</small>
                </div>
                <span class="ap-badge-soft-primary">{{ $range === '7d' ? 'Daily (7 Days)' : ($range === '90d' ? 'Monthly (3 Months)' : 'Monthly (6 Months)') }}</span>
            </div>
            <div class="card-body">
                <div style="position: relative; height: 270px;">
                    <canvas id="apGrowthChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">
                <h5>Tenant Approval Breakdown</h5>
                <small class="text-muted">Live status across {{ number_format($metrics['total_companies']) }} portals</small>
            </div>
            <div class="card-body d-flex flex-column justify-content-between">
                @if($metrics['total_companies'] === 0)
                    @include('admin.components.empty-state', [
                        'icon' => 'bi-building',
                        'title' => 'No companies registered yet',
                        'description' => 'Tenant status distribution will appear once companies register.',
                    ])
                @else
                    <div style="position: relative; height: 200px;">
                        <canvas id="apCompanyStatusChart"></canvas>
                    </div>
                    <div class="row g-2 text-center mt-2 pt-2 border-top small">
                        <div class="col-3">
                            <div class="fw-bold text-success">{{ $metrics['approved_companies'] }}</div>
                            <div class="text-muted" style="font-size: 11px;">Approved</div>
                        </div>
                        <div class="col-3">
                            <div class="fw-bold text-warning">{{ $metrics['pending_companies'] }}</div>
                            <div class="text-muted" style="font-size: 11px;">Pending</div>
                        </div>
                        <div class="col-3">
                            <div class="fw-bold text-secondary">{{ $metrics['suspended_companies'] }}</div>
                            <div class="text-muted" style="font-size: 11px;">Suspended</div>
                        </div>
                        <div class="col-3">
                            <div class="fw-bold text-danger">{{ $metrics['rejected_companies'] }}</div>
                            <div class="text-muted" style="font-size: 11px;">Rejected</div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Pending Approvals Banner (only if pending > 0) -->
@if($pendingCompaniesList->isNotEmpty())
<div class="card mb-4 border-warning">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <h5><i class="bi bi-hourglass-split text-warning me-1"></i> Pending Company Approvals ({{ $metrics['pending_companies'] }})</h5>
            <small class="text-muted">Companies awaiting verification before portal activation.</small>
        </div>
        <a href="{{ route('admin.companies.index', ['approval_status' => 'pending']) }}" class="btn btn-sm btn-outline-warning text-dark">View Queue</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Company</th>
                        <th>Email</th>
                        <th>Subdomain</th>
                        <th>Registered</th>
                        <th style="width: 140px;">Review</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($pendingCompaniesList as $pending)
                        <tr>
                            <td class="fw-semibold">{{ $pending->name }}</td>
                            <td class="small">{{ $pending->email }}</td>
                            <td><code>{{ $pending->subdomain ?: 'Unassigned' }}</code></td>
                            <td class="small text-muted">{{ $pending->created_at?->diffForHumans() }}</td>
                            <td>
                                <a href="{{ route('admin.companies.show', $pending) }}" class="btn btn-sm btn-primary">Review</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif

<!-- Recent Tables & Activity -->
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5><i class="bi bi-building me-1"></i> Recent Consultancy &amp; Company Portals</h5>
                <a href="{{ route('admin.companies.index') }}" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Company</th>
                                <th>Plan</th>
                                <th>Approval</th>
                                <th>Registered</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentCompanies as $company)
                                <tr>
                                    <td>
                                        <a href="{{ route('admin.companies.show', $company) }}" class="fw-semibold text-decoration-none">{{ $company->name }}</a>
                                        <div class="small text-muted">{{ $company->subdomain ?: $company->email }}</div>
                                    </td>
                                    <td>{{ $company->subscriptionPlan?->name ?: 'Unassigned' }}</td>
                                    <td>
                                        <span class="{{ $company->approval_status === 'approved' ? 'ap-badge-soft-success' : ($company->approval_status === 'pending' ? 'ap-badge-soft-warning' : 'ap-badge-soft-danger') }}">
                                            {{ ucfirst($company->approval_status) }}
                                        </span>
                                    </td>
                                    <td class="small text-muted">{{ $company->created_at?->format('d M Y') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-4">No companies registered yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5><i class="bi bi-receipt me-1"></i> Recent Transactions</h5>
                <a href="{{ route('admin.billing.index') }}" class="btn btn-sm btn-outline-primary">Billing</a>
            </div>
            <div class="list-group list-group-flush">
                @forelse($recentTransactions as $txn)
                    <div class="list-group-item d-flex justify-content-between align-items-center py-2.5">
                        <div>
                            <div class="fw-semibold">{{ $txn->company?->name ?: 'Platform' }}</div>
                            <div class="small text-muted">{{ $txn->order_reference }} &middot; {{ strtoupper($txn->gateway) }}</div>
                        </div>
                        <div class="text-end">
                            <div class="fw-bold">{{ $txn->currency }} {{ number_format((float) $txn->total_amount, 2) }}</div>
                            <span class="{{ $txn->status === 'paid' ? 'ap-badge-soft-success' : 'ap-badge-soft-secondary' }}">{{ ucfirst($txn->status) }}</span>
                        </div>
                    </div>
                @empty
                    <div class="list-group-item text-center text-muted py-4">No transactions recorded yet.</div>
                @endforelse
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5><i class="bi bi-journal-text me-1"></i> Recent Audit Events</h5>
                <a href="{{ route('admin.operations.activity-logs') }}" class="btn btn-sm btn-outline-secondary">Audit Logs</a>
            </div>
            <div class="list-group list-group-flush">
                @forelse($recentLogs as $log)
                    <div class="list-group-item py-2.5">
                        <div class="d-flex justify-content-between gap-2">
                            <span class="fw-semibold small text-truncate">{{ $log->action }}</span>
                            <span class="small text-muted text-nowrap">{{ $log->created_at?->diffForHumans() }}</span>
                        </div>
                        <div class="small text-muted">{{ $log->company?->name ?: 'Platform' }}</div>
                    </div>
                @empty
                    <div class="list-group-item text-center text-muted py-4">No activity recorded yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const chartData = @json($chartData);

    const growthCanvas = document.getElementById('apGrowthChart');
    if (growthCanvas && window.Chart) {
        new Chart(growthCanvas, {
            type: 'bar',
            data: {
                labels: chartData.labels || [],
                datasets: [
                    {
                        label: 'Revenue (INR)',
                        data: chartData.revenue || [],
                        backgroundColor: 'rgba(79, 70, 229, 0.85)',
                        borderRadius: 6,
                        yAxisID: 'y',
                    },
                    {
                        label: 'New Applications',
                        data: chartData.applications || [],
                        type: 'line',
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 129, 0.12)',
                        tension: 0.35,
                        fill: true,
                        yAxisID: 'y1',
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'top', labels: { boxWidth: 12, font: { size: 12 } } },
                    tooltip: { padding: 10 }
                },
                scales: {
                    y: {
                        type: 'linear',
                        position: 'left',
                        beginAtZero: true,
                        grid: { color: '#f1f5f9' }
                    },
                    y1: {
                        type: 'linear',
                        position: 'right',
                        beginAtZero: true,
                        grid: { drawOnChartArea: false }
                    },
                    x: {
                        grid: { display: false }
                    }
                }
            }
        });
    }

    const statusCanvas = document.getElementById('apCompanyStatusChart');
    if (statusCanvas && window.Chart) {
        new Chart(statusCanvas, {
            type: 'doughnut',
            data: {
                labels: ['Approved', 'Pending', 'Suspended', 'Rejected'],
                datasets: [{
                    data: [
                        {{ (int) $metrics['approved_companies'] }},
                        {{ (int) $metrics['pending_companies'] }},
                        {{ (int) $metrics['suspended_companies'] }},
                        {{ (int) $metrics['rejected_companies'] }}
                    ],
                    backgroundColor: ['#10b981', '#f59e0b', '#64748b', '#ef4444'],
                    borderWidth: 0,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '68%',
                plugins: {
                    legend: { display: false }
                }
            }
        });
    }
});
</script>
@endpush
