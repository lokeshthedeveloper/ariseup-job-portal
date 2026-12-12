@extends('layouts.admin')

@section('title', 'Activity Logs')
@section('page-title', 'Platform Activity & Audit Logs')
@section('page-subtitle', 'Audit administrative actions, tenant approvals, billing events, and security logs.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Activity Logs</li>
@endsection

@section('content')

<form method="GET" class="card shadow-sm mb-4">
    <div class="card-body row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small">Company Filter</label>
            <select name="company_id" class="form-select form-select-sm">
                <option value="">All Companies</option>
                @foreach($companies as $comp)
                    <option value="{{ $comp->id }}" {{ (int) request('company_id') === (int) $comp->id ? 'selected' : '' }}>{{ $comp->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-5">
            <label class="form-label small">Action Keyword</label>
            <input type="text" name="action" class="form-control form-control-sm" value="{{ request('action') }}" placeholder="e.g. company.approved, refund">
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-sm btn-primary w-100">Filter</button>
            <a href="{{ route('admin.operations.activity-logs') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
        </div>
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Time</th><th>Company</th><th>Action</th><th>Actor</th><th>IP</th><th>Metadata</th></tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td class="small text-muted">{{ $log->created_at?->format('d M Y H:i:s') }}</td>
                        <td>{{ $log->company?->name ?: 'Platform' }}</td>
                        <td><code>{{ $log->action }}</code></td>
                        <td class="small">{{ class_basename((string) $log->actor_type) }} #{{ $log->actor_id }}</td>
                        <td class="small text-muted">{{ $log->ip_address ?: '-' }}</td>
                        <td class="small"><code>{{ $log->metadata ? json_encode($log->metadata) : '-' }}</code></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No audit events recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $logs->links() }}</div>
</div>
@endsection
