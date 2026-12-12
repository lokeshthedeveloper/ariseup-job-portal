@extends('company.layouts.app')

@section('title', 'Hiring & Revenue Analytics - ' . config('app.name'))
@section('page-title', 'Hiring & Revenue Analytics')
@section('page-subtitle', 'Conversion metrics across job postings, ATS stages, employers, and tenant revenue.')

@section('page-actions')
    @canFeature('company_dashboard.export')
        <a href="{{ route('company.analytics.export') }}" class="btn btn-sm btn-primary">
            <i class="bi bi-download"></i> Export Job Metrics CSV
        </a>
    @endcanFeature
@endsection

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="cp-stat-card">
                <div class="cp-stat-icon cp-tone-indigo"><i class="bi bi-briefcase-fill"></i></div>
                <div class="cp-stat-meta">
                    <div class="cp-stat-label">Active / Total Jobs</div>
                    <div class="cp-stat-value">{{ number_format($summary['jobs_active']) }} / {{ number_format($summary['jobs_total']) }}</div>
                    <div class="cp-stat-sub">{{ number_format($summary['employers_total'] ?? 0) }} employer account(s)</div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="cp-stat-card">
                <div class="cp-stat-icon cp-tone-blue"><i class="bi bi-file-earmark-person-fill"></i></div>
                <div class="cp-stat-meta">
                    <div class="cp-stat-label">Applications / Interviews</div>
                    <div class="cp-stat-value">{{ number_format($summary['applications_total']) }} / {{ number_format($summary['interviews_total']) }}</div>
                    <div class="cp-stat-sub">{{ number_format($summary['candidates_total'] ?? 0) }} active candidates</div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="cp-stat-card">
                <div class="cp-stat-icon cp-tone-emerald"><i class="bi bi-award-fill"></i></div>
                <div class="cp-stat-meta">
                    <div class="cp-stat-label">Accepted Offers</div>
                    <div class="cp-stat-value">{{ number_format($summary['offers_accepted']) }}</div>
                    <div class="cp-stat-sub">Confirmed hires across pipeline</div>
                </div>
            </div>
        </div>

        @canFeature('company_dashboard.view_earnings')
        <div class="col-xl-3 col-md-6">
            <div class="cp-stat-card">
                <div class="cp-stat-icon cp-tone-amber"><i class="bi bi-cash-stack"></i></div>
                <div class="cp-stat-meta">
                    <div class="cp-stat-label">Resume Service Revenue</div>
                    <div class="cp-stat-value">INR {{ number_format($summary['resume_service_revenue'], 2) }}</div>
                    <div class="cp-stat-sub">Sub spend: INR {{ number_format($summary['subscription_spend'] ?? 0, 0) }} · Ref comm: INR {{ number_format($summary['referral_commissions_total'] ?? 0, 0) }}</div>
                </div>
            </div>
        </div>
        @else
        <div class="col-xl-3 col-md-6">
            <div class="cp-stat-card">
                <div class="cp-stat-icon cp-tone-purple"><i class="bi bi-building-check"></i></div>
                <div class="cp-stat-meta">
                    <div class="cp-stat-label">Active Candidates</div>
                    <div class="cp-stat-value">{{ number_format($summary['candidates_total'] ?? 0) }}</div>
                    <div class="cp-stat-sub">Approved tenant pool</div>
                </div>
            </div>
        </div>
        @endcanFeature
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="mb-0">ATS Hiring Funnel Breakdown</h5>
                </div>
                <div class="card-body">
                    @php
                        $maxCount = max(1, (int) ($funnelStages->max('applications_count') ?? 1));
                    @endphp
                    @forelse($funnelStages as $stage)
                        @php
                            $barWidth = round(((int) $stage->applications_count / $maxCount) * 100);
                        @endphp
                        <div class="mb-3 last:mb-0">
                            <div class="d-flex justify-content-between align-items-center mb-1" style="font-size: 13.5px;">
                                <span class="fw-semibold text-dark">{{ $stage->name }}</span>
                                <span class="badge cp-badge-soft-indigo">{{ $stage->applications_count }}</span>
                            </div>
                            <div class="progress" style="height: 7px; background-color: #f1f5f9;">
                                <div class="progress-bar" role="progressbar"
                                     style="width: {{ $barWidth }}%; background-color: {{ $stage->color ?? '#4f46e5' }}; border-radius: 9999px;"
                                     aria-valuenow="{{ $stage->applications_count }}" aria-valuemin="0" aria-valuemax="{{ $maxCount }}">
                                </div>
                            </div>
                        </div>
                    @empty
                        @include('company.components.empty-state', [
                            'icon' => 'bi bi-funnel',
                            'title' => 'No ATS stages configured',
                            'description' => 'Stages will populate automatically once hiring pipelines are active.',
                        ])
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Top Performing Jobs</h5>
                    @canFeature('job_posting.view')
                        <a href="{{ route('company.jobs.index') }}" class="btn btn-sm btn-outline-secondary">View All Jobs</a>
                    @endcanFeature
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Job Title</th>
                                <th>Views</th>
                                <th>Applications</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($topJobs as $job)
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $job->title }}</div>
                                        @if($job->display_company_name)
                                            <div class="text-muted" style="font-size: 12px;">{{ $job->display_company_name }}</div>
                                        @endif
                                    </td>
                                    <td>{{ number_format((int) $job->views_count) }}</td>
                                    <td><span class="fw-semibold">{{ number_format((int) $job->live_applications_count) }}</span></td>
                                    <td>
                                        <span class="badge {{ $job->status === 'active' ? 'cp-badge-soft-success' : 'cp-badge-soft-slate' }}">
                                            {{ ucfirst($job->status) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4">
                                        @include('company.components.empty-state', [
                                            'icon' => 'bi bi-briefcase',
                                            'title' => 'No job postings yet',
                                            'description' => 'Create jobs to compare views and applicant conversion.',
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

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Top Hiring Employers</h5>
            @canFeature('employer_management.view')
                <a href="{{ route('company.employers.index') }}" class="btn btn-sm btn-outline-secondary">Employers Directory</a>
            @endcanFeature
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Employer / Organization</th>
                        <th>Email</th>
                        <th class="text-end">Published Jobs</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($topEmployers ?? [] as $emp)
                        <tr>
                            <td class="fw-semibold text-dark">{{ $emp->company_name ?: $emp->fullname }}</td>
                            <td class="text-muted">{{ $emp->email }}</td>
                            <td class="text-end">
                                <span class="badge cp-badge-soft-indigo">{{ number_format((int) $emp->job_postings_count) }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3">
                                @include('company.components.empty-state', [
                                    'icon' => 'bi bi-building',
                                    'title' => 'No employers recorded yet',
                                    'description' => 'Client employers and their job volumes will appear here.',
                                ])
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
