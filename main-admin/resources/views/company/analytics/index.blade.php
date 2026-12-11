@extends('company.layouts.app')

@section('title', 'Hiring & Revenue Analytics')
@section('page-title', 'Hiring & Revenue Analytics')

@section('content')
<div class="dashboard-content">
    <div class="d-flex justify-content-end mb-3">
        @canFeature('company_dashboard.export')
        <a href="{{ route('company.analytics.export') }}" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-download me-1"></i> Export Job Metrics CSV
        </a>
        @endcanFeature
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="card border-0 shadow-sm card-body"><div class="small text-muted">Active / Total Jobs</div><div class="fs-4 fw-bold">{{ $summary['jobs_active'] }} / {{ $summary['jobs_total'] }}</div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm card-body"><div class="small text-muted">Applications / Interviews</div><div class="fs-4 fw-bold">{{ $summary['applications_total'] }} / {{ $summary['interviews_total'] }}</div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm card-body"><div class="small text-muted">Accepted Offers</div><div class="fs-4 fw-bold text-success">{{ $summary['offers_accepted'] }}</div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm card-body"><div class="small text-muted">Resume Service Revenue</div><div class="fs-4 fw-bold text-primary">INR {{ number_format($summary['resume_service_revenue'], 2) }}</div></div></div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white"><h5 class="mb-0">ATS Hiring Funnel Breakdown</h5></div>
                <div class="card-body">
                    @forelse($funnelStages as $stage)
                        <div class="d-flex justify-content-between align-items-center mb-2 border-bottom pb-2">
                            <span>{{ $stage->name }}</span>
                            <span class="badge bg-primary rounded-pill">{{ $stage->applications_count }}</span>
                        </div>
                    @empty
                        <p class="text-muted mb-0">No ATS stages configured yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white"><h5 class="mb-0">Top Performing Jobs</h5></div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Job</th><th>Views</th><th>Applications</th></tr></thead>
                        <tbody>
                            @forelse($topJobs as $job)
                                <tr>
                                    <td>{{ $job->title }}</td>
                                    <td>{{ $job->views_count }}</td>
                                    <td>{{ $job->live_applications_count }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-muted text-center py-3">No job postings yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
