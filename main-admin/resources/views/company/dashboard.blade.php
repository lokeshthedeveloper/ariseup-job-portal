@extends('company.layouts.app')

@section('title', 'Company Dashboard - ' . config('app.name'))
@section('page-title', 'Company Dashboard')

@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
    /* Compact & Modern Dashboard Styling */
    .dashboard-content {
        font-family: 'Plus Jakarta Sans', sans-serif;
        background-color: #f8fafc;
    }

    /* Compact Stat Cards - Horizontal Layout */
    .stat-card {
        background: #ffffff;
        border-radius: 12px;
        border: 1px solid rgba(226, 232, 240, 0.8);
        padding: 16px;
        transition: all 0.2s ease-in-out;
        position: relative;
        overflow: hidden;
        display: flex;
        align-items: center;
        gap: 16px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
    }

    .stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.05);
        border-color: rgba(203, 213, 225, 1);
    }

    .stat-icon-wrapper {
        width: 48px;
        height: 48px;
        min-width: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        transition: transform 0.3s ease;
    }

    .stat-card:hover .stat-icon-wrapper {
        transform: scale(1.1);
    }

    .stat-content {
        flex-grow: 1;
    }

    .stat-title {
        color: #64748b;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 4px;
    }

    .stat-value {
        color: #0f172a;
        font-size: 1.5rem;
        font-weight: 700;
        line-height: 1.1;
        margin-bottom: 0;
    }

    /* Gradient Themes for Icons */
    .icon-blue { background: linear-gradient(135deg, #e0f2fe 0%, #bae6fd 100%); color: #0284c7; }
    .icon-emerald { background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%); color: #059669; }
    .icon-amber { background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%); color: #d97706; }
    .icon-rose { background: linear-gradient(135deg, #ffe4e6 0%, #fecdd3 100%); color: #e11d48; }
    .icon-indigo { background: linear-gradient(135deg, #e0e7ff 0%, #c7d2fe 100%); color: #4f46e5; }
    .icon-purple { background: linear-gradient(135deg, #f3e8ff 0%, #e9d5ff 100%); color: #7e22ce; }
    .icon-cyan { background: linear-gradient(135deg, #cffafe 0%, #a5f3fc 100%); color: #0891b2; }

    /* Section Cards (Tables & Lists) */
    .section-card {
        background: #ffffff;
        border-radius: 12px;
        border: 1px solid rgba(226, 232, 240, 0.8);
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
        height: 100%;
    }
    
    .section-header {
        padding: 16px 20px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .section-title {
        font-size: 1rem;
        font-weight: 700;
        color: #1e293b;
        margin: 0;
    }

    /* Custom Table */
    .table-custom {
        margin-bottom: 0;
    }
    .table-custom th {
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #64748b;
        font-weight: 600;
        border-bottom: 1px solid #f1f5f9;
        padding: 12px 20px;
        background: #f8fafc;
    }
    .table-custom td {
        padding: 16px 20px;
        vertical-align: middle;
        font-size: 0.875rem;
        color: #334155;
        border-bottom: 1px solid #f1f5f9;
    }
    .table-custom tr:last-child td {
        border-bottom: none;
    }
    .candidate-name {
        font-weight: 600;
        color: #0f172a;
    }
    
    /* Status Badges */
    .badge-soft-success { background: #d1fae5; color: #065f46; border-radius: 6px; padding: 4px 8px; font-weight: 600; font-size: 0.7rem; }
    .badge-soft-warning { background: #fef3c7; color: #92400e; border-radius: 6px; padding: 4px 8px; font-weight: 600; font-size: 0.7rem; }
    .badge-soft-danger { background: #fee2e2; color: #991b1b; border-radius: 6px; padding: 4px 8px; font-weight: 600; font-size: 0.7rem; }
    
    /* Activity List */
    .activity-list {
        padding: 0;
        margin: 0;
        list-style: none;
    }
    .activity-item {
        padding: 16px 20px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        gap: 16px;
    }
    .activity-item:last-child {
        border-bottom: none;
    }
    .activity-icon {
        width: 36px;
        height: 36px;
        min-width: 36px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
    }
    .activity-content p {
        margin: 0 0 4px 0;
        font-size: 0.875rem;
        color: #334155;
        line-height: 1.4;
    }
    .activity-time {
        font-size: 0.75rem;
        color: #64748b;
    }
</style>
@endpush

@section('content')

    @if(isset($company) && $company->approval_status !== 'approved')
        <div class="alert alert-{{ $company->approval_status === 'rejected' ? 'danger' : 'warning' }} border-0 shadow-sm mb-4">
            <strong>Portal Status: {{ ucfirst($company->approval_status) }}</strong> —
            @if($company->approval_status === 'pending')
                Your registration is awaiting Super Admin approval and domain activation. You can configure your profile and theme in the meantime.
            @elseif($company->approval_status === 'rejected')
                Your registration was not approved{{ $company->rejection_reason ? ': ' . $company->rejection_reason : '.' }}
            @else
                Your portal is currently suspended. Contact support for assistance.
            @endif
        </div>
    @endif

    <!-- Top Metrics Row 1 -->
    <div class="row gx-3 gy-3 mb-3">
        <!-- Total Post Jobs -->
        <div class="col-xl-3 col-lg-6 col-md-6 col-sm-12">
            <div class="stat-card">
                <div class="stat-icon-wrapper icon-indigo">
                    <i class="bi bi-briefcase-fill"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-title">Total Jobs Posted</div>
                    <h4 class="stat-value">{{ number_format($data['total_post_jobs']) }}</h4>
                </div>
            </div>
        </div>

        <!-- Active Jobs -->
        <div class="col-xl-3 col-lg-6 col-md-6 col-sm-12">
            <div class="stat-card">
                <div class="stat-icon-wrapper icon-emerald">
                    <i class="bi bi-check-circle-fill"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-title">Active Jobs</div>
                    <h4 class="stat-value">{{ number_format($data['active_jobs']) }}</h4>
                </div>
            </div>
        </div>
        
        <!-- Inactive Jobs -->
        <div class="col-xl-3 col-lg-6 col-md-6 col-sm-12">
            <div class="stat-card">
                <div class="stat-icon-wrapper icon-rose">
                    <i class="bi bi-x-circle-fill"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-title">Inactive Jobs</div>
                    <h4 class="stat-value">{{ number_format($data['inactive_jobs']) }}</h4>
                </div>
            </div>
        </div>

        <!-- Total Earning -->
        <div class="col-xl-3 col-lg-6 col-md-6 col-sm-12">
            <div class="stat-card">
                <div class="stat-icon-wrapper icon-amber">
                    <i class="bi bi-currency-dollar"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-title">Total Earnings</div>
                    <h4 class="stat-value">INR {{ number_format($data['total_earning']) }}</h4>
                </div>
            </div>
        </div>
    </div>

    <!-- Top Metrics Row 2 -->
    <div class="row gx-3 gy-3 mb-4">
        <!-- Employee Count -->
        <div class="col-xl-4 col-lg-4 col-md-12 col-sm-12">
            <div class="stat-card">
                <div class="stat-icon-wrapper icon-blue">
                    <i class="bi bi-people-fill"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-title">Employees</div>
                    <h4 class="stat-value">{{ number_format($data['employee_count']) }}</h4>
                </div>
            </div>
        </div>

        <!-- Employer Count -->
        <div class="col-xl-4 col-lg-4 col-md-12 col-sm-12">
            <div class="stat-card">
                <div class="stat-icon-wrapper icon-purple">
                    <i class="bi bi-building-fill"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-title">Employers</div>
                    <h4 class="stat-value">{{ number_format($data['employer_count']) }}</h4>
                </div>
            </div>
        </div>

        <!-- Referral Count -->
        <div class="col-xl-4 col-lg-4 col-md-12 col-sm-12">
            <div class="stat-card">
                <div class="stat-icon-wrapper icon-cyan">
                    <i class="bi bi-person-lines-fill"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-title">Referrals</div>
                    <h4 class="stat-value">{{ number_format($data['referral_count']) }}</h4>
                </div>
            </div>
        </div>
    </div>

    <div class="row gx-3 gy-3 mb-4">
        <div class="col-xl-3 col-lg-6 col-md-6">
            <div class="stat-card">
                <div class="stat-icon-wrapper icon-indigo"><i class="bi bi-wallet2"></i></div>
                <div class="stat-content">
                    <div class="stat-title">Wallet Resume Credits</div>
                    <h4 class="stat-value">{{ number_format($data['wallet_resume_credits'] ?? 0) }}</h4>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-lg-6 col-md-6">
            <div class="stat-card">
                <div class="stat-icon-wrapper icon-cyan"><i class="bi bi-envelope-paper"></i></div>
                <div class="stat-content">
                    <div class="stat-title">Email &amp; SMS Credits</div>
                    <h4 class="stat-value">{{ number_format($data['wallet_comm_credits'] ?? 0) }}</h4>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-lg-6 col-md-6">
            <div class="stat-card">
                <div class="stat-icon-wrapper icon-emerald"><i class="bi bi-unlock-fill"></i></div>
                <div class="stat-content">
                    <div class="stat-title">Unlocked Resumes</div>
                    <h4 class="stat-value">{{ number_format($data['resume_unlocks'] ?? 0) }}</h4>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-lg-6 col-md-6">
            <div class="stat-card">
                <div class="stat-icon-wrapper icon-amber"><i class="bi bi-megaphone-fill"></i></div>
                <div class="stat-content">
                    <div class="stat-title">Referral Campaigns</div>
                    <h4 class="stat-value">{{ number_format($data['active_campaigns'] ?? 0) }}</h4>
                </div>
            </div>
        </div>
    </div>

    <!-- Detailed Sections -->
    @if(!empty($usageSummary['plan']))
        <div class="section-card mb-4 p-3">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <span class="badge bg-primary me-2">{{ $usageSummary['plan']->name }}</span>
                    <span class="small text-muted">
                        Jobs: <strong>{{ $usageSummary['jobs_used'] }} / {{ $usageSummary['jobs_limit'] ?? '∞' }}</strong> ·
                        Employers: <strong>{{ $usageSummary['employers_used'] }} / {{ $usageSummary['employers_limit'] ?? '∞' }}</strong> ·
                        Sub-Recruiters: <strong>{{ $usageSummary['sub_recruiters_used'] }} / {{ $usageSummary['sub_recruiters_limit'] ?? '∞' }}</strong>
                    </span>
                </div>
                <a href="{{ route('company.subscription.index') }}" class="btn btn-sm btn-outline-primary">Manage Subscription</a>
            </div>
        </div>
    @endif

    <div class="row gx-3 gy-3 mb-4">
        <!-- Recent Applications Table -->
        <div class="col-xl-8 col-lg-12">
            <div class="section-card">
                <div class="section-header">
                    <h3 class="section-title">Recent Applications</h3>
                    <a href="{{ route('company.applications.index') }}" class="btn btn-sm btn-light border" style="font-size: 0.8rem; font-weight: 600;">View All</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-custom table-hover">
                        <thead>
                            <tr>
                                <th>Candidate</th>
                                <th>Applied Role</th>
                                <th>Applied Date</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentApplications ?? [] as $application)
                                <tr>
                                    <td>
                                        <div class="candidate-name">{{ $application->employee?->fullname ?? 'Candidate #' . $application->employee_id }}</div>
                                        <div class="text-muted" style="font-size: 0.75rem;">{{ $application->employee?->email ?? '' }}</div>
                                    </td>
                                    <td class="fw-medium">{{ $application->jobPosting?->title ?? 'Job #' . $application->job_posting_id }}</td>
                                    <td>{{ $application->applied_at?->format('M d, Y') ?? $application->created_at?->format('M d, Y') }}</td>
                                    <td>
                                        <span class="badge-soft-success">{{ $application->currentStage?->name ?? ucfirst($application->status) }}</span>
                                    </td>
                                    <td>
                                        <a href="{{ route('company.applications.show', $application) }}" class="btn btn-sm btn-link text-primary p-0" title="Review Application">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">No job applications received yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Recent Activity Feed -->
        <div class="col-xl-4 col-lg-12">
            <div class="section-card">
                <div class="section-header">
                    <h3 class="section-title">Recent Activity</h3>
                </div>
                <div class="activity-container">
                    <ul class="activity-list">
                        @forelse($recentActivity ?? [] as $log)
                            <li class="activity-item">
                                <div class="activity-icon icon-blue"><i class="bi bi-activity"></i></div>
                                <div class="activity-content">
                                    <p><strong>{{ class_basename((string) $log->actor_type) ?: 'System' }}</strong> — <code>{{ $log->action }}</code></p>
                                    <span class="activity-time">{{ $log->created_at?->diffForHumans() }}</span>
                                </div>
                            </li>
                        @empty
                            <li class="activity-item">
                                <div class="activity-content text-muted small">No recent activity recorded yet.</div>
                            </li>
                        @endforelse
                    </ul>
                </div>
                <div class="p-3 text-center border-top" style="background: #f8fafc; border-radius: 0 0 12px 12px;">
                    <a href="{{ route('company.analytics.index') }}" class="text-primary" style="font-size: 0.85rem; font-weight: 600; text-decoration: none;">Open Analytics Dashboard</a>
                </div>
            </div>
        </div>
    </div>

@endsection
