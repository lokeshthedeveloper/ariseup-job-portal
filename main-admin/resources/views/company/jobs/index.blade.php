@extends('company.layouts.app')

@section('title', 'Job Postings - ' . config('app.name'))
@section('page-title', 'Job Postings')
@section('page-subtitle', 'Manage jobs published directly by ' . $company->name . ' and your registered client employers.')

@section('page-actions')
    @canFeature('job_posting.view')
        <a href="{{ route('company.engagements.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-briefcase-fill"></i> Engagements
        </a>
    @endcanFeature
    @canFeature('job_posting.create')
        <a href="{{ route('company.jobs.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg"></i> Post New Job
        </a>
    @endcanFeature
@endsection

@section('content')
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5 class="mb-0">Published Requisitions</h5>
                <small class="text-muted">{{ number_format($jobs->total()) }} total posting(s)</small>
            </div>
        </div>
        <div class="card-body border-bottom bg-light-subtle py-3">
            <form method="GET" action="{{ route('company.jobs.index') }}" class="row g-2 align-items-center">
                <div class="col-md-4">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search title, company, or location...">
                </div>
                <div class="col-md-3">
                    <select name="employer_id" class="form-select form-select-sm">
                        <option value="">All Employers</option>
                        @foreach($employers as $emp)
                            <option value="{{ $emp->id }}" {{ (string) request('employer_id') === (string) $emp->id ? 'selected' : '' }}>
                                {{ $emp->company_name ?: $emp->fullname }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        @foreach(\App\Models\JobPosting::STATUSES as $st)
                            <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
                    @if(request()->hasAny(['q', 'employer_id', 'status']))
                        <a href="{{ route('company.jobs.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Job Title &amp; Company</th>
                        <th>Employer Owner</th>
                        <th>Type / Mode</th>
                        <th>Engagement</th>
                        <th>Views / Apps</th>
                        <th>Status</th>
                        <th class="text-end" style="min-width: 240px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($jobs as $job)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="fw-semibold text-dark">{{ $job->title }}</span>
                                    @if($job->is_featured)
                                        <span class="badge cp-badge-soft-warning">Featured</span>
                                    @endif
                                    @if($job->is_urgent)
                                        <span class="badge cp-badge-soft-danger">Urgent</span>
                                    @endif
                                </div>
                                <div class="text-muted" style="font-size: 12px;">
                                    {{ $job->display_company_name }} · {{ $job->location_text ?: 'Remote / Unspecified' }}
                                </div>
                            </td>
                            <td>
                                <span class="text-dark fw-medium">
                                    {{ $job->employer ? ($job->employer->company_name ?: $job->employer->fullname) : 'Consultancy Direct' }}
                                </span>
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <span class="badge cp-badge-soft-slate">{{ ucwords(str_replace('_', ' ', $job->employment_type)) }}</span>
                                    <span class="badge cp-badge-soft-info">{{ ucfirst($job->work_mode) }}</span>
                                </div>
                            </td>
                            <td>
                                <span class="badge cp-badge-soft-indigo">{{ ucwords(str_replace('_', ' ', $job->engagement_model ?? 'self_managed')) }}</span>
                            </td>
                            <td>
                                <div class="text-dark fw-medium">{{ number_format((int) $job->applications_count) }} apps</div>
                                <div class="text-muted" style="font-size: 12px;">{{ number_format((int) $job->views_count) }} views</div>
                            </td>
                            <td>
                                <span class="badge {{ $job->status === 'active' ? 'cp-badge-soft-success' : ($job->status === 'draft' ? 'cp-badge-soft-slate' : 'cp-badge-soft-danger') }}">
                                    {{ ucfirst($job->status) }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1 flex-wrap justify-content-end">
                                    @canFeature('job_posting.edit')
                                        <a href="{{ route('company.jobs.edit', $job) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                        <form action="{{ route('company.jobs.toggle-status', $job) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-outline-{{ $job->status === 'active' ? 'secondary' : 'success' }}">
                                                {{ $job->status === 'active' ? 'Pause' : 'Activate' }}
                                            </button>
                                        </form>
                                    @endcanFeature
                                    @canFeature('job_posting.feature_boost')
                                        <form action="{{ route('company.jobs.toggle-featured', $job) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-outline-warning">
                                                {{ $job->is_featured ? 'Unfeature' : 'Feature' }}
                                            </button>
                                        </form>
                                    @endcanFeature
                                    @canFeature('job_posting.delete')
                                        <form action="{{ route('company.jobs.destroy', $job) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this job posting?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Job" aria-label="Delete Job">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @endcanFeature
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                @include('company.components.empty-state', [
                                    'icon' => 'bi bi-briefcase',
                                    'title' => 'No job postings found',
                                    'description' => 'Try adjusting your search filters or publish a new job posting for your company.',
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

        @if($jobs->hasPages())
            <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="text-muted small">Showing {{ $jobs->firstItem() }}–{{ $jobs->lastItem() }} of {{ $jobs->total() }}</div>
                {{ $jobs->links() }}
            </div>
        @endif
    </div>
@endsection
