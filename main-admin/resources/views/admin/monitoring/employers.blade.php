@extends('layouts.admin')

@section('title', 'Platform Employers Monitoring')
@section('page-title', 'Cross-Tenant Employers')
@section('page-subtitle', 'Monitor registered employers and job counts across all tenant portals.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Employers Monitoring</li>
@endsection

@section('content')
<form method="GET" class="card mb-4 card-body row g-2 align-items-center">
    <div class="col-md-4">
        <select name="company_id" class="form-select form-select-sm">
            <option value="">All Companies</option>
            @foreach($companies as $c)
                <option value="{{ $c->id }}" {{ (int) request('company_id') === (int) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6"><input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search employer, company name, or email"></div>
    <div class="col-md-2 d-flex gap-2">
        <button type="submit" class="btn btn-sm btn-primary flex-grow-1">Filter</button>
        @if(request()->anyFilled(['company_id', 'q']))
            <a href="{{ route('admin.monitoring.employers') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
        @endif
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Employer</th><th>Company Portal</th><th>Email</th><th>Jobs</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($employers as $emp)
                    <tr>
                        <td><strong>{{ $emp->company_name ?: $emp->fullname }}</strong><div class="small text-muted">{{ $emp->fullname }}</div></td>
                        <td>{{ $emp->company?->name ?: 'N/A' }}</td>
                        <td>{{ $emp->email }}</td>
                        <td>{{ $emp->job_postings_count }}</td>
                        <td><span class="badge bg-{{ $emp->is_active ? 'success' : 'secondary' }}">{{ $emp->is_active ? 'Active' : 'Inactive' }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No employers found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $employers->links() }}</div>
</div>
@endsection
