@extends('layouts.admin')

@section('title', 'Platform Candidates Monitoring')
@section('page-title', 'Cross-Tenant Candidates')
@section('page-subtitle', 'Monitor candidate memberships and approval statuses across all tenant companies.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Candidates Monitoring</li>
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
    <div class="col-md-6"><input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search candidate name or email"></div>
    <div class="col-md-2 d-flex gap-2">
        <button type="submit" class="btn btn-sm btn-primary flex-grow-1">Filter</button>
        @if(request()->anyFilled(['company_id', 'q']))
            <a href="{{ route('admin.monitoring.employees') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
        @endif
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Candidate</th><th>Company Portal</th><th>Email</th><th>Status</th><th>Joined</th></tr></thead>
            <tbody>
                @forelse($memberships as $m)
                    <tr>
                        <td class="fw-semibold">{{ $m->employee?->fullname ?: 'Candidate #' . $m->employee_id }}</td>
                        <td>{{ $m->company?->name ?: 'N/A' }}</td>
                        <td>{{ $m->employee?->email ?: '-' }}</td>
                        <td>
                            <span class="badge bg-{{ $m->isActive() ? 'success' : 'secondary' }}">
                                {{ ucfirst($m->approval_status ?? ($m->isActive() ? 'approved' : 'suspended')) }}
                            </span>
                        </td>
                        <td class="small text-muted">{{ $m->created_at?->format('d M Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No candidate memberships found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $memberships->links() }}</div>
</div>
@endsection
