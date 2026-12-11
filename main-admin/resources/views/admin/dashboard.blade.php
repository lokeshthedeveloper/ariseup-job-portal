@extends('layouts.admin')

@section('title', 'Platform Dashboard')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <h2 class="mb-0"><i class="bi bi-speedometer2"></i> Platform Command Dashboard</h2>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.dashboard.export') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-download"></i> Export CSV
        </a>
        <a href="{{ route('admin.plans.index') }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-layers"></i> Manage Plans
        </a>
        <a href="{{ route('admin.companies.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg"></i> Add Company
        </a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3 col-sm-6">
        <div class="card shadow-sm border-0 bg-primary bg-opacity-10">
            <div class="card-body">
                <div class="text-muted small fw-semibold text-uppercase">Companies</div>
                <div class="fs-3 fw-bold text-primary">{{ number_format($metrics['total_companies']) }}</div>
                <div class="small text-muted">{{ $metrics['approved_companies'] }} approved · {{ $metrics['pending_companies'] }} pending</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card shadow-sm border-0 bg-success bg-opacity-10">
            <div class="card-body">
                <div class="text-muted small fw-semibold text-uppercase">Monthly Revenue</div>
                <div class="fs-3 fw-bold text-success">INR {{ number_format($metrics['revenue_mtd'], 2) }}</div>
                <div class="small text-muted">Total collected: INR {{ number_format($metrics['revenue_total'], 2) }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card shadow-sm border-0 bg-info bg-opacity-10">
            <div class="card-body">
                <div class="text-muted small fw-semibold text-uppercase">Active Jobs / Applications</div>
                <div class="fs-3 fw-bold text-info">{{ number_format($metrics['active_jobs']) }} / {{ number_format($metrics['total_applications']) }}</div>
                <div class="small text-muted">{{ number_format($metrics['total_jobs']) }} total jobs posted</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card shadow-sm border-0 bg-warning bg-opacity-10">
            <div class="card-body">
                <div class="text-muted small fw-semibold text-uppercase">Network Actors</div>
                <div class="fs-3 fw-bold text-dark">{{ number_format($metrics['total_employers'] + $metrics['total_employees']) }}</div>
                <div class="small text-muted">{{ $metrics['total_employers'] }} employers · {{ $metrics['total_employees'] }} candidates · {{ $metrics['total_referrals'] }} referrals</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3 col-sm-6">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <div class="text-muted small fw-semibold text-uppercase">Platform Wallet Credits</div>
                <div class="fs-4 fw-bold text-primary">{{ number_format($metrics['wallet_resume_credits'] ?? 0) }}</div>
                <a href="{{ route('admin.wallets.index') }}" class="small text-decoration-none">Manage Wallets →</a>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <div class="text-muted small fw-semibold text-uppercase">Resume Unlocks</div>
                <div class="fs-4 fw-bold text-dark">{{ number_format($metrics['resume_unlocks_total'] ?? 0) }}</div>
                <a href="{{ route('admin.rewards.index') }}" class="small text-decoration-none">Reward Rules →</a>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <div class="text-muted small fw-semibold text-uppercase">Active Engagements</div>
                <div class="fs-4 fw-bold text-dark">{{ number_format($metrics['active_engagements'] ?? 0) }}</div>
                <a href="{{ route('admin.engagements.index') }}" class="small text-decoration-none">Engagement Models →</a>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <div class="text-muted small fw-semibold text-uppercase">Referral Campaigns</div>
                <div class="fs-4 fw-bold text-dark">{{ number_format($metrics['active_referral_campaigns'] ?? 0) }}</div>
                <a href="{{ route('admin.referral-plans.index') }}" class="small text-decoration-none">Partner Plans →</a>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-building"></i> Recent Consultancy &amp; Company Portals</h5>
                <a href="{{ route('admin.companies.index') }}" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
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
                                    <span class="badge bg-{{ $company->approval_status === 'approved' ? 'success' : ($company->approval_status === 'pending' ? 'warning text-dark' : 'danger') }}">
                                        {{ ucfirst($company->approval_status) }}
                                    </span>
                                </td>
                                <td class="small text-muted">{{ $company->created_at?->format('d M Y') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">No companies yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-receipt"></i> Recent Transactions</h5>
                <a href="{{ route('admin.billing.index') }}" class="btn btn-sm btn-outline-primary">Billing</a>
            </div>
            <div class="list-group list-group-flush">
                @forelse($recentTransactions as $txn)
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-semibold">{{ $txn->company?->name ?: 'Platform' }}</div>
                            <div class="small text-muted">{{ $txn->order_reference }} · {{ strtoupper($txn->gateway) }}</div>
                        </div>
                        <div class="text-end">
                            <div class="fw-bold">{{ $txn->currency }} {{ number_format((float) $txn->total_amount, 2) }}</div>
                            <span class="badge bg-{{ $txn->status === 'paid' ? 'success' : 'secondary' }}">{{ ucfirst($txn->status) }}</span>
                        </div>
                    </div>
                @empty
                    <div class="list-group-item text-center text-muted py-3">No transactions recorded yet.</div>
                @endforelse
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-journal-text"></i> Recent Audit Events</h5>
                <a href="{{ route('admin.operations.activity-logs') }}" class="btn btn-sm btn-outline-secondary">Audit Logs</a>
            </div>
            <div class="list-group list-group-flush">
                @forelse($recentLogs as $log)
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between">
                            <span class="fw-semibold small">{{ $log->action }}</span>
                            <span class="small text-muted">{{ $log->created_at?->diffForHumans() }}</span>
                        </div>
                        <div class="small text-muted">{{ $log->company?->name ?: 'Platform' }}</div>
                    </div>
                @empty
                    <div class="list-group-item text-center text-muted py-3">No activity recorded yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
