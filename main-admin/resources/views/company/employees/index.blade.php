@extends('company.layouts.app')

@section('title', 'Candidates - ' . config('app.name'))
@section('page-title', 'Candidate Directory')

@section('content')
<div class="dashboard-widg-bar d-block">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show">{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-md-3">
            <div class="card card-body py-2">
                <small class="text-muted text-uppercase fw-semibold">Approved Quota</small>
                <div class="fs-5 fw-bold">
                    {{ $quotaSummary['approved'] }} / {{ $quotaSummary['limit'] ?? 'Unlimited' }}
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-body py-2">
                <small class="text-muted text-uppercase fw-semibold">Pending Approval</small>
                <div class="fs-5 fw-bold text-warning">{{ $quotaSummary['pending'] }}</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-body py-2">
                <small class="text-muted text-uppercase fw-semibold">Rejected</small>
                <div class="fs-5 fw-bold text-danger">{{ $quotaSummary['rejected'] }}</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-body py-2">
                <small class="text-muted text-uppercase fw-semibold">Suspended</small>
                <div class="fs-5 fw-bold text-secondary">{{ $quotaSummary['suspended'] }}</div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h4 class="mb-0">Registered Candidates ({{ $company->name }})</h4>
                <small class="text-muted">Manage candidate approvals, quota capacity, and portal access.</small>
            </div>
            <form method="GET" action="{{ route('company.employees.index') }}" class="d-flex flex-wrap gap-2">
                <select name="approval_status" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    <option value="pending" {{ request('approval_status') === 'pending' ? 'selected' : '' }}>Pending ({{ $quotaSummary['pending'] }})</option>
                    <option value="approved" {{ request('approval_status') === 'approved' ? 'selected' : '' }}>Approved ({{ $quotaSummary['approved'] }})</option>
                    <option value="rejected" {{ request('approval_status') === 'rejected' ? 'selected' : '' }}>Rejected ({{ $quotaSummary['rejected'] }})</option>
                    <option value="suspended" {{ request('approval_status') === 'suspended' ? 'selected' : '' }}>Suspended ({{ $quotaSummary['suspended'] }})</option>
                </select>
                <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search name, email, or skill...">
                <button type="submit" class="btn btn-outline-secondary btn-sm">Search</button>
            </form>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Candidate &amp; Code</th>
                            <th>Headline</th>
                            <th>Contact</th>
                            <th>Completion</th>
                            <th>Membership Status</th>
                            <th width="260">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($memberships as $m)
                            @php
                                $approvalState = $m->approval_status ?? ($m->isActive() ? 'approved' : 'suspended');
                                $badgeColor = match($approvalState) {
                                    'approved' => 'success',
                                    'pending' => 'warning text-dark',
                                    'rejected' => 'danger',
                                    default => 'secondary',
                                };
                            @endphp
                            <tr>
                                <td>
                                    <strong>{{ $m->employee?->fullname }}</strong>
                                    <div class="small text-muted">{{ $m->employee_code }}</div>
                                </td>
                                <td>
                                    <div>{{ $m->employeeProfile?->headline ?? '—' }}</div>
                                    @if($m->employeeProfile?->city?->name)
                                        <small class="text-muted">{{ $m->employeeProfile->city->name }}</small>
                                    @endif
                                </td>
                                <td>
                                    <div>{{ $m->employee?->email }}</div>
                                    <small class="text-muted">{{ $m->employee?->mobile_number }}</small>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border">{{ $m->employeeProfile?->profile_completion_score ?? 0 }}%</span>
                                </td>
                                <td>
                                    <span class="badge bg-{{ $badgeColor }} text-capitalize">{{ $approvalState }}</span>
                                    @if($m->rejection_reason)
                                        <div class="small text-muted mt-1">{{ \Illuminate\Support\Str::limit($m->rejection_reason, 40) }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        <a href="{{ route('company.employees.show', $m) }}" class="btn btn-sm btn-outline-primary">View</a>
                                        @canFeature('employee_management.edit')
                                            @if(!$m->isActive())
                                                <form action="{{ route('company.employees.approve', $m) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-success">Approve</button>
                                                </form>
                                            @endif
                                            @if($m->isPending())
                                                <form action="{{ route('company.employees.reject', $m) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">Reject</button>
                                                </form>
                                            @endif
                                        @endcanFeature
                                        @canFeature('employee_management.suspend')
                                            @if($m->isActive())
                                                <form action="{{ route('company.employees.suspend', $m) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-secondary">Suspend</button>
                                                </form>
                                            @endif
                                        @endcanFeature
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No candidates registered on this portal yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $memberships->links() }}</div>
        </div>
    </div>
</div>
@endsection
