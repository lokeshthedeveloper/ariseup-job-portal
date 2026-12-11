@extends('layouts.admin')

@section('title', 'Platform Jobs Monitoring')

@section('content')
<h2 class="mb-4"><i class="bi bi-briefcase"></i> Cross-Tenant Job Postings</h2>
<form method="GET" class="card shadow-sm mb-3 card-body row g-2">
    <div class="col-md-4">
        <select name="company_id" class="form-select form-select-sm">
            <option value="">All Companies</option>
            @foreach($companies as $c)
                <option value="{{ $c->id }}" {{ (int) request('company_id') === (int) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3">
        <select name="status" class="form-select form-select-sm">
            <option value="">All Statuses</option>
            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
            <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
            <option value="closed" {{ request('status') === 'closed' ? 'selected' : '' }}>Closed</option>
        </select>
    </div>
    <div class="col-md-3"><input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search job title"></div>
    <div class="col-md-2"><button type="submit" class="btn btn-sm btn-primary w-100">Filter</button></div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Job Title</th><th>Company Portal</th><th>Employer</th><th>Applications</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($jobs as $job)
                    <tr>
                        <td><strong>{{ $job->title }}</strong><div class="small text-muted">{{ $job->location_text }}</div></td>
                        <td>{{ $job->company?->name ?: 'N/A' }}</td>
                        <td>{{ $job->display_company_name ?: $job->employer?->fullname }}</td>
                        <td>{{ $job->applications_count }}</td>
                        <td><span class="badge bg-{{ $job->status === 'active' ? 'success' : 'secondary' }}">{{ ucfirst($job->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No jobs found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $jobs->links() }}</div>
</div>
@endsection
