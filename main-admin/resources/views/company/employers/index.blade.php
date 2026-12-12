@extends('company.layouts.app')

@section('title', 'Employers - ' . config('app.name'))
@section('page-title', 'Employers Directory')
@section('page-subtitle', 'Manage client employers and hiring teams registered under ' . $company->name . '.')

@section('page-actions')
    @canFeature('employer_management.create')
        <a href="{{ route('company.employers.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg"></i> Add Employer
        </a>
    @endcanFeature
@endsection

@section('content')
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <h5 class="mb-0">Registered Employers</h5>
                <small class="text-muted">{{ number_format($employers->total()) }} employer account(s)</small>
            </div>
            <form method="GET" action="{{ route('company.employers.index') }}" class="d-flex gap-2">
                <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search name, company, or email..." style="min-width: 240px;">
                <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                @if(request('q'))
                    <a href="{{ route('company.employers.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                @endif
            </form>
        </div>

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
                        <th class="text-end" style="min-width: 190px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($employers as $emp)
                        <tr>
                            <td>
                                <div class="fw-semibold text-dark">{{ $emp->company_name ?: $emp->fullname }}</div>
                                <div class="text-muted" style="font-size: 12px;">{{ $emp->fullname }} · {{ ucfirst($emp->company_type) }}</div>
                            </td>
                            <td>
                                <span class="badge {{ $emp->parent_employer_id ? 'cp-badge-soft-slate' : 'cp-badge-soft-indigo' }}">
                                    {{ ucwords(str_replace('_', ' ', $emp->role_label ?: 'owner')) }}
                                </span>
                                @if($emp->parentEmployer)
                                    <div class="text-muted mt-1" style="font-size: 11.5px;">Under: {{ $emp->parentEmployer->company_name ?: $emp->parentEmployer->fullname }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="text-dark">{{ $emp->email }}</div>
                                <div class="text-muted" style="font-size: 12px;">{{ $emp->mobile_number }}</div>
                            </td>
                            <td>{{ $emp->industry?->name ?? '—' }}</td>
                            <td><span class="badge cp-badge-soft-slate">{{ number_format((int) $emp->job_postings_count) }}</span></td>
                            <td>
                                <span class="badge {{ $emp->is_verified ? 'cp-badge-soft-success' : 'cp-badge-soft-warning' }}">
                                    {{ $emp->is_verified ? 'Verified' : 'Unverified' }}
                                </span>
                            </td>
                            <td>
                                <span class="badge {{ $emp->is_active ? 'cp-badge-soft-success' : 'cp-badge-soft-danger' }}">
                                    {{ $emp->is_active ? 'Active' : 'Suspended' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1 flex-wrap justify-content-end">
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
                        <tr>
                            <td colspan="8">
                                @include('company.components.empty-state', [
                                    'icon' => 'bi bi-building',
                                    'title' => 'No employers found',
                                    'description' => 'Create client employer accounts or allow self-registration on your tenant portal.',
                                    'actionUrl' => \Illuminate\Support\Facades\Blade::check('canFeature', 'employer_management.create') ? route('company.employers.create') : null,
                                    'actionLabel' => 'Add Employer',
                                    'actionIcon' => 'bi bi-plus-lg',
                                ])
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($employers->hasPages())
            <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="text-muted small">Showing {{ $employers->firstItem() }}–{{ $employers->lastItem() }} of {{ $employers->total() }}</div>
                {{ $employers->links() }}
            </div>
        @endif
    </div>
@endsection
