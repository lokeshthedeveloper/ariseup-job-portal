@extends('company.layouts.app')

@section('title', 'Job Postings - ' . config('app.name'))
@section('page-title', 'All Company Job Postings')

@section('content')
<div class="dashboard-widg-bar d-block">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h4 class="mb-0">Job Postings ({{ $company->name }})</h4>
                <small class="text-muted">View and manage jobs posted by your consultancy and all registered employers.</small>
            </div>
            @canFeature('job_posting.create')
            <a href="{{ route('company.jobs.create') }}" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-plus me-1"></i> Post New Job
            </a>
            @endcanFeature
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('company.jobs.index') }}" class="row g-2 mb-4">
                <div class="col-md-4">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search job title, company, or location...">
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
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-outline-secondary btn-sm">Filter</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Job Title & Company</th>
                            <th>Employer Owner</th>
                            <th>Type / Mode</th>
                            <th>Views / Apps</th>
                            <th>Status</th>
                            <th width="210">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($jobs as $job)
                            <tr>
                                <td>
                                    <strong>{{ $job->title }}</strong>
                                    @if($job->is_featured) <span class="badge bg-warning text-dark">Featured</span> @endif
                                    @if($job->is_urgent) <span class="badge bg-danger">Urgent</span> @endif
                                    <div class="small text-muted">{{ $job->display_company_name }} • {{ $job->location_text ?: 'Remote / Unspecified' }}</div>
                                </td>
                                <td>{{ $job->employer ? ($job->employer->company_name ?: $job->employer->fullname) : 'Consultancy Direct' }}</td>
                                <td>
                                    <span class="badge bg-light text-dark border">{{ ucwords(str_replace('_', ' ', $job->employment_type)) }}</span>
                                    <span class="badge bg-info text-dark">{{ ucfirst($job->work_mode) }}</span>
                                </td>
                                <td>
                                    <span class="small text-muted">{{ $job->views_count }} views • {{ $job->applications_count }} apps</span>
                                </td>
                                <td>
                                    <span class="badge bg-{{ $job->status === 'active' ? 'success' : ($job->status === 'draft' ? 'secondary' : 'danger') }}">
                                        {{ ucfirst($job->status) }}
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex gap-1 flex-wrap">
                                        @canFeature('job_posting.edit')
                                        <a href="{{ route('company.jobs.edit', $job) }}" class="btn btn-sm btn-warning">Edit</a>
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
                                            <button type="submit" class="btn btn-sm btn-outline-primary">
                                                {{ $job->is_featured ? 'Unfeature' : 'Feature' }}
                                            </button>
                                        </form>
                                        @endcanFeature
                                        @canFeature('job_posting.delete')
                                        <form action="{{ route('company.jobs.destroy', $job) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this job posting?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                        @endcanFeature
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No job postings found for {{ $company->name }}.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $jobs->links() }}</div>
        </div>
    </div>
</div>
@endsection
