@extends('company.layouts.app')

@section('title', 'Company Dashboard - ' . config('app.name'))
@section('page-title', 'Company Dashboard')
@section('page-subtitle', 'Monitor active requisitions, candidate pipeline, credits, and workspace operations for ' . ($company->name ?? config('app.name')) . '.')

@section('page-actions')
    @canFeature('job_posting.create')
        <a href="{{ route('company.jobs.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg"></i> Post New Job
        </a>
    @endcanFeature
    @canFeature('employee_management.view')
        <a href="{{ route('company.candidates.search') }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-search"></i> Search Resumes
        </a>
    @endcanFeature
    @canFeature('company_dashboard.view')
        <a href="{{ route('company.analytics.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-graph-up-arrow"></i> Analytics
        </a>
    @endcanFeature
@endsection

@section('content')
    @if(isset($company) && $company->approval_status !== 'approved')
        <div class="alert alert-{{ $company->approval_status === 'rejected' ? 'danger' : 'warning' }} d-flex align-items-start gap-2 mb-4" role="alert">
            <i class="bi bi-shield-exclamation mt-1"></i>
            <div>
                <strong>Portal Status: {{ ucfirst($company->approval_status) }}</strong> —
                @if($company->approval_status === 'pending')
                    Your registration is awaiting Super Admin approval and domain activation. You can configure your profile and theme in the meantime.
                @elseif($company->approval_status === 'rejected')
                    Your registration was not approved{{ $company->rejection_reason ? ': ' . $company->rejection_reason : '.' }}
                @else
                    Your portal is currently suspended. Contact support for assistance.
                @endif
            </div>
        </div>
    @endif

    <!-- Subscription Plan & Quota Strip -->
    @if(!empty($usageSummary['plan']))
        <div class="card mb-4">
            <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-3 py-3">
                <div class="d-flex flex-wrap align-items-center gap-3">
                    <span class="badge cp-badge-soft-indigo px-3 py-2">
                        <i class="bi bi-stars me-1"></i> {{ $usageSummary['plan']->name }} Plan
                    </span>
                    <div class="d-flex flex-wrap gap-3 text-muted" style="font-size: 13px;">
                        <span>Jobs: <strong class="text-dark">{{ $usageSummary['jobs_used'] }} / {{ $usageSummary['jobs_limit'] ?? 'Unlimited' }}</strong></span>
                        <span>Approved Candidates: <strong class="text-dark">{{ $usageSummary['approved_candidates_used'] ?? $data['employee_count'] }} / {{ $usageSummary['approved_candidates_limit'] ?? 'Unlimited' }}</strong></span>
                        <span>Employers: <strong class="text-dark">{{ $usageSummary['employers_used'] }} / {{ $usageSummary['employers_limit'] ?? 'Unlimited' }}</strong></span>
                        <span>Staff: <strong class="text-dark">{{ $usageSummary['sub_recruiters_used'] }} / {{ $usageSummary['sub_recruiters_limit'] ?? 'Unlimited' }}</strong></span>
                    </div>
                </div>
                @canFeature('tenant_subscriptions.view_plans')
                    <a href="{{ route('company.subscription.index') }}" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-credit-card"></i> Manage Subscription
                    </a>
                @endcanFeature
            </div>
        </div>
    @endif

    <!-- Primary Recruitment & Workforce KPIs -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-md-6">
            @canFeature('job_posting.view')
                <a href="{{ route('company.jobs.index') }}" class="cp-stat-card">
            @else
                <div class="cp-stat-card">
            @endcanFeature
                <div class="cp-stat-icon cp-tone-indigo"><i class="bi bi-briefcase-fill"></i></div>
                <div class="cp-stat-meta">
                    <div class="cp-stat-label">Jobs Posted</div>
                    <div class="cp-stat-value">{{ number_format($data['total_post_jobs']) }}</div>
                    <div class="cp-stat-sub">
                        <span class="text-success fw-semibold">{{ number_format($data['active_jobs']) }} active</span>
                        · {{ number_format($data['inactive_jobs']) }} paused
                    </div>
                </div>
            @canFeature('job_posting.view')
                </a>
            @else
                </div>
            @endcanFeature
        </div>

        <div class="col-xl-3 col-md-6">
            @canFeature('ats_pipeline.view')
                <a href="{{ route('company.applications.index') }}" class="cp-stat-card">
            @else
                <div class="cp-stat-card">
            @endcanFeature
                <div class="cp-stat-icon cp-tone-emerald"><i class="bi bi-layers-fill"></i></div>
                <div class="cp-stat-meta">
                    <div class="cp-stat-label">Applications (ATS)</div>
                    <div class="cp-stat-value">{{ number_format($data['applications_count'] ?? 0) }}</div>
                    <div class="cp-stat-sub">Track pipeline &amp; interviews</div>
                </div>
            @canFeature('ats_pipeline.view')
                </a>
            @else
                </div>
            @endcanFeature
        </div>

        <div class="col-xl-3 col-md-6">
            @canFeature('employee_management.view')
                <a href="{{ route('company.employees.index') }}" class="cp-stat-card">
            @else
                <div class="cp-stat-card">
            @endcanFeature
                <div class="cp-stat-icon cp-tone-blue"><i class="bi bi-people-fill"></i></div>
                <div class="cp-stat-meta">
                    <div class="cp-stat-label">Candidates</div>
                    <div class="cp-stat-value">{{ number_format($data['employee_count']) }}</div>
                    <div class="cp-stat-sub">
                        @if(($data['pending_candidate_count'] ?? 0) > 0)
                            <span class="text-warning fw-semibold">{{ number_format($data['pending_candidate_count']) }} awaiting approval</span>
                        @else
                            Active member profiles
                        @endif
                    </div>
                </div>
            @canFeature('employee_management.view')
                </a>
            @else
                </div>
            @endcanFeature
        </div>

        <div class="col-xl-3 col-md-6">
            @canFeature('employer_management.view')
                <a href="{{ route('company.employers.index') }}" class="cp-stat-card">
            @else
                <div class="cp-stat-card">
            @endcanFeature
                <div class="cp-stat-icon cp-tone-purple"><i class="bi bi-building-fill"></i></div>
                <div class="cp-stat-meta">
                    <div class="cp-stat-label">Employers</div>
                    <div class="cp-stat-value">{{ number_format($data['employer_count']) }}</div>
                    <div class="cp-stat-sub">Registered hiring accounts</div>
                </div>
            @canFeature('employer_management.view')
                </a>
            @else
                </div>
            @endcanFeature
        </div>
    </div>

    <!-- Credits, Unlocks, Referrals & Earnings KPIs -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-md-6">
            @canFeature('tenant_subscriptions.view_plans')
                <a href="{{ route('company.wallet.index') }}" class="cp-stat-card">
            @else
                <div class="cp-stat-card">
            @endcanFeature
                <div class="cp-stat-icon cp-tone-indigo"><i class="bi bi-wallet2"></i></div>
                <div class="cp-stat-meta">
                    <div class="cp-stat-label">Wallet Credits</div>
                    <div class="cp-stat-value">{{ number_format($data['wallet_resume_credits'] ?? 0) }}</div>
                    <div class="cp-stat-sub">{{ number_format($data['wallet_comm_credits'] ?? 0) }} email &amp; SMS credits</div>
                </div>
            @canFeature('tenant_subscriptions.view_plans')
                </a>
            @else
                </div>
            @endcanFeature
        </div>

        <div class="col-xl-3 col-md-6">
            @canFeature('employee_management.view')
                <a href="{{ route('company.candidates.search') }}" class="cp-stat-card">
            @else
                <div class="cp-stat-card">
            @endcanFeature
                <div class="cp-stat-icon cp-tone-cyan"><i class="bi bi-unlock-fill"></i></div>
                <div class="cp-stat-meta">
                    <div class="cp-stat-label">Unlocked Resumes</div>
                    <div class="cp-stat-value">{{ number_format($data['resume_unlocks'] ?? 0) }}</div>
                    <div class="cp-stat-sub">Internal &amp; Talent Network</div>
                </div>
            @canFeature('employee_management.view')
                </a>
            @else
                </div>
            @endcanFeature
        </div>

        <div class="col-xl-3 col-md-6">
            @canFeature('referral_system.view')
                <a href="{{ route('company.referrals.index') }}" class="cp-stat-card">
            @else
                <div class="cp-stat-card">
            @endcanFeature
                <div class="cp-stat-icon cp-tone-amber"><i class="bi bi-person-lines-fill"></i></div>
                <div class="cp-stat-meta">
                    <div class="cp-stat-label">Referrals</div>
                    <div class="cp-stat-value">{{ number_format($data['referral_count']) }}</div>
                    <div class="cp-stat-sub">{{ number_format($data['active_campaigns'] ?? 0) }} active campaign(s)</div>
                </div>
            @canFeature('referral_system.view')
                </a>
            @else
                </div>
            @endcanFeature
        </div>

        @canFeature('company_dashboard.view_earnings')
        <div class="col-xl-3 col-md-6">
            @canFeature('resume_writing_service.view')
                <a href="{{ route('company.resume-services.index') }}" class="cp-stat-card">
            @else
                <div class="cp-stat-card">
            @endcanFeature
                <div class="cp-stat-icon cp-tone-emerald"><i class="bi bi-currency-rupee"></i></div>
                <div class="cp-stat-meta">
                    <div class="cp-stat-label">Resume Service Earnings</div>
                    <div class="cp-stat-value">INR {{ number_format($data['total_earning']) }}</div>
                    <div class="cp-stat-sub">Completed service orders</div>
                </div>
            @canFeature('resume_writing_service.view')
                </a>
            @else
                </div>
            @endcanFeature
        </div>
        @else
        <div class="col-xl-3 col-md-6">
            @canFeature('theme_branding.view')
                <a href="{{ route('company.theme.index') }}" class="cp-stat-card">
            @else
                <div class="cp-stat-card">
            @endcanFeature
                <div class="cp-stat-icon cp-tone-slate"><i class="bi bi-palette-fill"></i></div>
                <div class="cp-stat-meta">
                    <div class="cp-stat-label">Portal Branding</div>
                    <div class="cp-stat-value" style="font-size: 16px;">White-Label Theme</div>
                    <div class="cp-stat-sub">Customize components &amp; colors</div>
                </div>
            @canFeature('theme_branding.view')
                </a>
            @else
                </div>
            @endcanFeature
        </div>
        @endcanFeature
    </div>

    <!-- Pipeline Funnel & Recent Jobs -->
    <div class="row g-3 mb-4">
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Hiring Funnel Pipeline</h5>
                    @canFeature('ats_pipeline.view')
                        <a href="{{ route('company.applications.index') }}" class="btn btn-sm btn-outline-secondary">Open ATS</a>
                    @endcanFeature
                </div>
                <div class="card-body">
                    @php
                        $maxStageCount = max(1, (int) ($funnelStages->max('applications_count') ?? 1));
                    @endphp
                    @forelse($funnelStages as $stage)
                        @php
                            $pct = round(((int) $stage->applications_count / $maxStageCount) * 100);
                        @endphp
                        <div class="mb-3 last:mb-0">
                            <div class="d-flex justify-content-between align-items-center mb-1" style="font-size: 13px;">
                                <span class="fw-semibold text-dark d-flex align-items-center gap-2">
                                    <span class="rounded-circle d-inline-block" style="width: 8px; height: 8px; background-color: {{ $stage->color ?? '#4f46e5' }};"></span>
                                    {{ $stage->name }}
                                </span>
                                <span class="fw-bold text-dark">{{ $stage->applications_count }}</span>
                            </div>
                            <div class="progress" style="height: 6px; background-color: #f1f5f9;">
                                <div class="progress-bar" role="progressbar"
                                     style="width: {{ $pct }}%; background-color: {{ $stage->color ?? '#4f46e5' }}; border-radius: 9999px;"
                                     aria-valuenow="{{ $stage->applications_count }}" aria-valuemin="0" aria-valuemax="{{ $maxStageCount }}">
                                </div>
                            </div>
                        </div>
                    @empty
                        @include('company.components.empty-state', [
                            'icon' => 'bi bi-funnel',
                            'title' => 'No ATS pipeline stages yet',
                            'description' => 'Stages are created automatically when the first job or application enters your pipeline.',
                        ])
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Recent Job Postings</h5>
                    @canFeature('job_posting.view')
                        <a href="{{ route('company.jobs.index') }}" class="btn btn-sm btn-outline-secondary">All Jobs</a>
                    @endcanFeature
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Job Title</th>
                                <th>Work Mode</th>
                                <th>Applicants</th>
                                <th>Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentJobs ?? [] as $job)
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $job->title }}</div>
                                        <div class="text-muted" style="font-size: 12px;">{{ $job->display_company_name }}</div>
                                    </td>
                                    <td><span class="badge cp-badge-soft-slate">{{ ucfirst($job->work_mode) }}</span></td>
                                    <td><span class="fw-semibold">{{ $job->live_applications_count }}</span></td>
                                    <td>
                                        <span class="badge {{ $job->status === 'active' ? 'cp-badge-soft-success' : 'cp-badge-soft-warning' }}">
                                            {{ ucfirst($job->status) }}
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        @canFeature('job_posting.edit')
                                            <a href="{{ route('company.jobs.edit', $job) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                        @endcanFeature
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5">
                                        @include('company.components.empty-state', [
                                            'icon' => 'bi bi-briefcase',
                                            'title' => 'No job postings yet',
                                            'description' => 'Publish your first opening to start accepting candidate applications.',
                                            'actionUrl' => \Illuminate\Support\Facades\Blade::check('canFeature', 'job_posting.create') ? route('company.jobs.create') : null,
                                            'actionLabel' => 'Post New Job',
                                            'actionIcon' => 'bi bi-plus-lg',
                                        ])
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Applications & Activity Feed -->
    <div class="row g-3">
        <div class="col-xl-8">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Recent Applications</h5>
                    @canFeature('ats_pipeline.view')
                        <a href="{{ route('company.applications.index') }}" class="btn btn-sm btn-outline-secondary">View All</a>
                    @endcanFeature
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Candidate</th>
                                <th>Applied Role</th>
                                <th>Applied Date</th>
                                <th>Stage</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentApplications ?? [] as $application)
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $application->employee?->fullname ?? 'Candidate #' . $application->employee_id }}</div>
                                        <div class="text-muted" style="font-size: 12px;">{{ $application->employee?->email ?? '' }}</div>
                                    </td>
                                    <td class="fw-medium">{{ $application->jobPosting?->title ?? 'Job #' . $application->job_posting_id }}</td>
                                    <td class="text-muted">{{ $application->applied_at?->format('M d, Y') ?? $application->created_at?->format('M d, Y') }}</td>
                                    <td>
                                        <span class="badge text-white" style="background-color: {{ $application->currentStage?->color ?? '#4f46e5' }};">
                                            {{ $application->currentStage?->name ?? ucfirst($application->status) }}
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        @canFeature('ats_pipeline.view')
                                            <a href="{{ route('company.applications.show', $application) }}" class="btn btn-sm btn-outline-primary">Review</a>
                                        @endcanFeature
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5">
                                        @include('company.components.empty-state', [
                                            'icon' => 'bi bi-person-check',
                                            'title' => 'No applications received yet',
                                            'description' => 'Applications submitted on your portal will appear here for ATS review.',
                                        ])
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card h-100 d-flex flex-column">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Recent Activity</h5>
                </div>
                <div class="card-body p-0 flex-grow-1">
                    @forelse($recentActivity ?? [] as $log)
                        <div class="px-4 py-3 border-bottom d-flex align-items-start gap-3">
                            <span class="cp-stat-icon cp-tone-blue" style="width: 34px; height: 34px; min-width: 34px; font-size: 14px;">
                                <i class="bi bi-activity"></i>
                            </span>
                            <div class="min-w-0 flex-grow-1">
                                <div class="text-dark" style="font-size: 13px;">
                                    <strong>{{ class_basename((string) $log->actor_type) ?: 'System' }}</strong>
                                    <span class="text-muted">&middot;</span>
                                    <code>{{ $log->action }}</code>
                                </div>
                                <div class="text-muted" style="font-size: 12px;">{{ $log->created_at?->diffForHumans() }}</div>
                            </div>
                        </div>
                    @empty
                        @include('company.components.empty-state', [
                            'icon' => 'bi bi-clock-history',
                            'title' => 'No activity recorded',
                            'description' => 'Audit events from your team and portal workflows will show here.',
                        ])
                    @endforelse
                </div>
                @canFeature('company_dashboard.view')
                    <div class="card-footer text-center">
                        <a href="{{ route('company.analytics.index') }}" class="fw-semibold text-primary" style="font-size: 13px;">
                            Open Analytics &amp; Revenue Report &rarr;
                        </a>
                    </div>
                @endcanFeature
            </div>
        </div>
    </div>
@endsection
