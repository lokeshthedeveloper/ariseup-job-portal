@extends('company.layouts.app')

@section('title', 'Employers - ' . config('app.name'))
@section('page-title', 'Employers Directory')

@section('content')
<div class="dashboard-widg-bar d-block">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h4 class="mb-0">Registered Employers & Hiring Teams</h4>
                <small class="text-muted">Manage all client employers and sub-recruiters registered under {{ $company->name }}.</small>
            </div>
            <div class="d-flex gap-2">
                <form method="GET" action="{{ route('company.employers.index') }}" class="d-flex gap-2">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search name or email...">
                    <button type="submit" class="btn btn-outline-secondary btn-sm">Filter</button>
                </form>
                @canFeature('employer_management.create')
                <a href="{{ route('company.employers.create') }}" class="btn btn-primary btn-sm">
                    <i class="fa-solid fa-plus me-1"></i> Add Employer
                </a>
                @endcanFeature
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Employer / Company</th>
                            <th>Role</th>
                            <th>Contact</th>
                            <th>Industry</th>
                            <th>Jobs</th>
                            <th>Verified</th>
                            <th>Status</th>
                            <th width="200">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($employers as $emp)
                            <tr>
                                <td>
                                    <strong>{{ $emp->company_name ?: $emp->fullname }}</strong>
                                    <div class="small text-muted">{{ $emp->fullname }} • {{ ucfirst($emp->company_type) }}</div>
                                </td>
                                <td>
                                    <span class="badge bg-{{ $emp->parent_employer_id ? 'secondary' : 'primary' }}">
                                        {{ ucwords(str_replace('_', ' ', $emp->role_label ?: 'owner')) }}
                                    </span>
                                    @if($emp->parentEmployer)
                                        <div class="small text-muted">Under: {{ $emp->parentEmployer->company_name ?: $emp->parentEmployer->fullname }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div>{{ $emp->email }}</div>
                                    <div class="small text-muted">{{ $emp->mobile_number }}</div>
                                </td>
                                <td>{{ $emp->industry?->name ?? '—' }}</td>
                                <td><span class="badge bg-light text-dark border">{{ $emp->job_postings_count }}</span></td>
                                <td>
                                    <span class="badge bg-{{ $emp->is_verified ? 'success' : 'warning text-dark' }}">
                                        {{ $emp->is_verified ? 'Verified' : 'Unverified' }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-{{ $emp->is_active ? 'success' : 'danger' }}">
                                        {{ $emp->is_active ? 'Active' : 'Suspended' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex gap-1 flex-wrap">
                                        @canFeature('employer_management.approve')
                                        <form action="{{ route('company.employers.verify', $emp) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-outline-primary">
                                                {{ $emp->is_verified ? 'Unverify' : 'Verify' }}
                                            </button>
                                        </form>
                                        @endcanFeature
                                        @canFeature('employer_management.suspend')
                                        <form action="{{ route('company.employers.toggle-status', $emp) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-outline-{{ $emp->is_active ? 'danger' : 'success' }}">
                                                {{ $emp->is_active ? 'Suspend' : 'Activate' }}
                                            </button>
                                        </form>
                                        @endcanFeature
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">No employers registered under this company yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $employers->links() }}</div>
        </div>
    </div>
</div>
@endsection
