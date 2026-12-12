@extends('company.layouts.app')

@section('title', 'Candidates - ' . config('app.name'))
@section('page-title', 'Candidate Directory')
@section('page-subtitle', 'Approve, manage, and audit registered candidates in ' . $company->name . '.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('company.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Candidates</li>
@endsection

@section('page-actions')
    <a href="{{ route('company.candidates.search') }}" class="btn btn-outline-primary btn-sm">
        <i class="fa-solid fa-magnifying-glass"></i> Resume Search
    </a>
    @canFeature('employee_management.edit')
        <a href="{{ route('company.imports.index') }}" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-file-import"></i> Import Resumes
        </a>
    @endcanFeature
@endsection

@section('content')
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <a href="{{ route('company.employees.index', ['approval_status' => 'approved']) }}" class="cp-stat-card">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="cp-stat-label">Approved Quota</div>
                    <div class="cp-stat-value mt-1">{{ $quotaSummary['approved'] }} / {{ $quotaSummary['limit'] ?? 'Unlimited' }}</div>
                </div>
                <span class="cp-stat-icon cp-icon-emerald"><i class="fa-solid fa-user-check"></i></span>
            </div>
        </a>
    </div>
    <div class="col-6 col-xl-3">
        <a href="{{ route('company.employees.index', ['approval_status' => 'pending']) }}" class="cp-stat-card">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="cp-stat-label">Pending Approval</div>
                    <div class="cp-stat-value mt-1 text-warning">{{ $quotaSummary['pending'] }}</div>
                </div>
                <span class="cp-stat-icon cp-icon-amber"><i class="fa-solid fa-hourglass-half"></i></span>
            </div>
        </a>
    </div>
    <div class="col-6 col-xl-3">
        <a href="{{ route('company.employees.index', ['approval_status' => 'rejected']) }}" class="cp-stat-card">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="cp-stat-label">Rejected</div>
                    <div class="cp-stat-value mt-1 text-danger">{{ $quotaSummary['rejected'] }}</div>
                </div>
                <span class="cp-stat-icon cp-icon-rose"><i class="fa-solid fa-user-xmark"></i></span>
            </div>
        </a>
    </div>
    <div class="col-6 col-xl-3">
        <a href="{{ route('company.employees.index', ['approval_status' => 'suspended']) }}" class="cp-stat-card">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="cp-stat-label">Suspended</div>
                    <div class="cp-stat-value mt-1 text-secondary">{{ $quotaSummary['suspended'] }}</div>
                </div>
                <span class="cp-stat-icon cp-icon-slate"><i class="fa-solid fa-ban"></i></span>
            </div>
        </a>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h5 class="mb-0">Registered Candidates ({{ $company->name }})</h5>
            <small class="text-muted">Manage candidate approvals, quota capacity, and portal access.</small>
        </div>
        <form method="GET" action="{{ route('company.employees.index') }}" class="d-flex flex-wrap align-items-center gap-2">
            <select name="approval_status" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                <option value="">All Statuses</option>
                <option value="pending" @selected(request('approval_status') === 'pending')>Pending ({{ $quotaSummary['pending'] }})</option>
                <option value="approved" @selected(request('approval_status') === 'approved')>Approved ({{ $quotaSummary['approved'] }})</option>
                <option value="rejected" @selected(request('approval_status') === 'rejected')>Rejected ({{ $quotaSummary['rejected'] }})</option>
                <option value="suspended" @selected(request('approval_status') === 'suspended')>Suspended ({{ $quotaSummary['suspended'] }})</option>
            </select>
            <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" style="min-width: 210px;" placeholder="Search name, email, or skill...">
            <button type="submit" class="btn btn-primary btn-sm">Search</button>
            @if(request()->filled('approval_status') || request()->filled('q'))
                <a href="{{ route('company.employees.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            @endif
        </form>
    </div>

    <div class="card-body p-0">
        @if($memberships->isEmpty())
            @include('company.components.empty-state', [
                'icon' => 'fa-users',
                'title' => 'No candidates found',
                'description' => request()->filled('q') || request()->filled('approval_status')
                    ? 'Try clearing or adjusting your active candidate filters.'
                    : 'No candidates have joined this portal yet.',
                'actionLabel' => (request()->filled('q') || request()->filled('approval_status')) ? 'Reset Filters' : null,
                'actionUrl' => (request()->filled('q') || request()->filled('approval_status')) ? route('company.employees.index') : null,
            ])
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Candidate &amp; Code</th>
                            <th>Headline</th>
                            <th>Contact</th>
                            <th>Completion</th>
                            <th>Membership Status</th>
                            <th style="width: 250px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($memberships as $m)
                            @php
                                $approvalState = $m->approval_status ?? ($m->isActive() ? 'approved' : 'suspended');
                                $badgeClass = match($approvalState) {
                                    'approved' => 'cp-badge-soft-success',
                                    'pending' => 'cp-badge-soft-warning',
                                    'rejected' => 'cp-badge-soft-danger',
                                    default => 'cp-badge-soft-secondary',
                                };
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $m->employee?->fullname ?? 'Candidate #' . $m->employee_id }}</div>
                                    <div class="small text-muted">{{ $m->employee_code }}</div>
                                </td>
                                <td>
                                    <div>{{ $m->employeeProfile?->headline ?? '—' }}</div>
                                    @if($m->employeeProfile?->city?->name)
                                        <small class="text-muted">{{ $m->employeeProfile->city->name }}</small>
                                    @endif
                                </td>
                                <td>
                                    <div>{{ $m->employee?->email ?? '—' }}</div>
                                    <small class="text-muted">{{ $m->employee?->mobile_number ?? '—' }}</small>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border">{{ $m->employeeProfile?->profile_completion_score ?? 0 }}%</span>
                                </td>
                                <td>
                                    <span class="{{ $badgeClass }} text-capitalize">{{ $approvalState }}</span>
                                    @if($m->rejection_reason)
                                        <div class="small text-muted mt-1">{{ \Illuminate\Support\Str::limit($m->rejection_reason, 45) }}</div>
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
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-outline-danger js-moderation-trigger"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#moderationReasonModal"
                                                    data-action="{{ route('company.employees.reject', $m) }}"
                                                    data-title="Reject Candidate"
                                                    data-candidate="{{ $m->employee?->fullname ?? $m->employee_code }}"
                                                    data-submit-label="Confirm Reject"
                                                    data-submit-class="btn-danger"
                                                >Reject</button>
                                            @endif
                                        @endcanFeature
                                        @canFeature('employee_management.suspend')
                                            @if($m->isActive())
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-outline-secondary js-moderation-trigger"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#moderationReasonModal"
                                                    data-action="{{ route('company.employees.suspend', $m) }}"
                                                    data-title="Suspend Candidate"
                                                    data-candidate="{{ $m->employee?->fullname ?? $m->employee_code }}"
                                                    data-submit-label="Confirm Suspend"
                                                    data-submit-class="btn-secondary"
                                                >Suspend</button>
                                            @endif
                                        @endcanFeature
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    @if($memberships->hasPages())
        <div class="card-footer bg-white d-flex justify-content-end">
            {{ $memberships->links() }}
        </div>
    @endif
</div>

<div class="modal fade" id="moderationReasonModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="" id="moderationReasonForm" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="moderationReasonTitle">Update Candidate Status</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-3">Candidate: <strong id="moderationCandidateName"></strong></p>
                <label for="moderationReasonInput" class="form-label">Reason (optional)</label>
                <textarea name="rejection_reason" id="moderationReasonInput" rows="3" maxlength="500" class="form-control" placeholder="Provide optional notes visible to company admins..."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" id="moderationSubmitBtn" class="btn btn-danger btn-sm">Confirm</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('moderationReasonForm');
    const titleEl = document.getElementById('moderationReasonTitle');
    const candidateEl = document.getElementById('moderationCandidateName');
    const submitBtn = document.getElementById('moderationSubmitBtn');
    const reasonInput = document.getElementById('moderationReasonInput');

    document.querySelectorAll('.js-moderation-trigger').forEach(function (btn) {
        btn.addEventListener('click', function () {
            form.setAttribute('action', btn.dataset.action || '');
            titleEl.textContent = btn.dataset.title || 'Update Candidate Status';
            candidateEl.textContent = btn.dataset.candidate || '';
            submitBtn.textContent = btn.dataset.submitLabel || 'Confirm';
            submitBtn.className = 'btn btn-sm ' + (btn.dataset.submitClass || 'btn-danger');
            if (reasonInput) reasonInput.value = '';
        });
    });
});
</script>
@endpush
