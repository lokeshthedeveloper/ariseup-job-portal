@extends('company.layouts.app')

@section('title', ($employee->fullname ?? 'Candidate') . ' - ' . config('app.name'))
@section('page-title', $employee->fullname ?? 'Candidate Profile Details')
@section('page-subtitle', ($profile?->headline ?? 'Candidate Profile') . ' · ' . $membership->employee_code)

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('company.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('company.employees.index') }}">Candidates</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $employee->fullname ?? 'Details' }}</li>
@endsection

@section('page-actions')
    @canFeature('employee_management.edit')
        @if(!$membership->isActive())
            <form action="{{ route('company.employees.approve', $membership) }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-success btn-sm">Approve Candidate</button>
            </form>
        @endif
        @if($membership->isPending())
            <button type="button" class="btn btn-outline-danger btn-sm js-detail-moderation"
                data-bs-toggle="modal" data-bs-target="#detailModerationModal"
                data-action="{{ route('company.employees.reject', $membership) }}"
                data-title="Reject Candidate"
                data-submit-label="Confirm Reject"
                data-submit-class="btn-danger">
                Reject
            </button>
        @endif
    @endcanFeature
    @canFeature('employee_management.suspend')
        @if($membership->isActive())
            <button type="button" class="btn btn-outline-secondary btn-sm js-detail-moderation"
                data-bs-toggle="modal" data-bs-target="#detailModerationModal"
                data-action="{{ route('company.employees.suspend', $membership) }}"
                data-title="Suspend Candidate"
                data-submit-label="Confirm Suspend"
                data-submit-class="btn-secondary">
                Suspend
            </button>
        @endif
    @endcanFeature
    <a href="{{ route('company.employees.index') }}" class="btn btn-outline-secondary btn-sm">Back to Candidates</a>
@endsection

@section('content')
@php
    $approvalState = $membership->approval_status ?? ($membership->isActive() ? 'approved' : 'suspended');
    $badgeClass = match($approvalState) {
        'approved' => 'cp-badge-soft-success',
        'pending' => 'cp-badge-soft-warning',
        'rejected' => 'cp-badge-soft-danger',
        default => 'cp-badge-soft-secondary',
    };
@endphp

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <h5 class="mb-0">Candidate Overview</h5>
            <span class="{{ $badgeClass }} text-capitalize">{{ $approvalState }}</span>
        </div>
        @if($membership->rejection_reason)
            <small class="text-danger">Reason: {{ $membership->rejection_reason }}</small>
        @endif
    </div>
    <div class="card-body row g-4">
        <div class="col-md-6">
            <h6 class="text-uppercase text-muted small fw-semibold mb-2">Contact &amp; Availability</h6>
            <p class="mb-1"><strong>Email:</strong> {{ $employee->email ?? '—' }}</p>
            <p class="mb-1"><strong>Phone:</strong> {{ $employee->mobile_number ?? '—' }}</p>
            <p class="mb-1"><strong>Location:</strong> {{ collect([$profile?->address_line, $profile?->city?->name, $profile?->state?->name])->filter()->implode(', ') ?: 'Not set' }}</p>
            <p class="mb-1"><strong>Experience:</strong> {{ $profile?->total_experience_years ?? 0 }} yrs {{ $profile?->total_experience_months ?? 0 }} mos</p>
            <p class="mb-0"><strong>Availability:</strong> {{ $profile?->availability_status ?? 'Not specified' }}</p>
        </div>
        <div class="col-md-6">
            <h6 class="text-uppercase text-muted small fw-semibold mb-2">Resume &amp; Public URL</h6>
            @if($canViewResume && ($latestResume || $profile?->resume_file_path))
                <p class="mb-2 small">
                    <span class="badge bg-light text-dark border">{{ $latestResume?->original_filename ?? $profile?->resume_file_name ?? 'Uploaded Resume' }}</span>
                    @if($latestResume?->parsing_status)
                        <span class="badge bg-info text-dark ms-1">Parser: {{ $latestResume->parsing_status }}</span>
                    @endif
                </p>
                <div class="border rounded overflow-hidden bg-light mb-2" style="height: 420px;">
                    <iframe
                        src="{{ route('company.employees.resume-preview', $membership) }}#toolbar=0"
                        title="Candidate Resume Preview"
                        class="w-100 h-100 border-0"
                    ></iframe>
                </div>
            @else
                <p class="text-muted small mb-2">No resume uploaded or resume viewing disabled by permissions.</p>
            @endif
            @if($profile?->is_public_profile && $profile?->public_slug)
                <p class="mb-0"><strong>Public URL:</strong> <code>/{{ '@' . $profile->public_slug }}</code></p>
            @endif
        </div>
        @if($profile?->summary)
            <div class="col-12 border-top pt-3">
                <h6 class="fw-semibold">Professional Summary</h6>
                <p class="text-muted mb-0">{{ $profile->summary }}</p>
            </div>
        @endif
    </div>
</div>

<div class="row g-3">
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header"><h5 class="mb-0">Skills</h5></div>
            <div class="card-body">
                @forelse($skills as $sk)
                    <span class="cp-badge-soft-primary me-1 mb-1">{{ $sk->skill_name }} ({{ $sk->experience_years }}y)</span>
                @empty
                    <p class="text-muted small mb-0">No skills added.</p>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header"><h5 class="mb-0">Employment &amp; Education</h5></div>
            <div class="card-body">
                @foreach($employments as $emp)
                    <div class="mb-2 pb-2 border-bottom">
                        <strong>{{ $emp->designation_name }}</strong> at {{ $emp->organization_name }}
                        <div class="small text-muted">{{ $emp->start_date?->format('M Y') }} - {{ $emp->end_date?->format('M Y') ?? 'Present' }}</div>
                    </div>
                @endforeach
                @foreach($educations as $ed)
                    <div class="mb-2">
                        <strong>{{ $ed->course_name }}</strong> — {{ $ed->institute_name }} ({{ $ed->completion_year }})
                    </div>
                @endforeach
                @if($employments->isEmpty() && $educations->isEmpty())
                    <p class="text-muted small mb-0">No employment or education records added.</p>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="detailModerationModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="" id="detailModerationForm" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="detailModerationTitle">Update Candidate Status</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <label for="detailModerationReason" class="form-label">Reason (optional)</label>
                <textarea name="rejection_reason" id="detailModerationReason" rows="3" maxlength="500" class="form-control" placeholder="Enter reason for rejection or suspension..."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" id="detailModerationSubmit" class="btn btn-danger btn-sm">Confirm</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('detailModerationForm');
    const titleEl = document.getElementById('detailModerationTitle');
    const submitBtn = document.getElementById('detailModerationSubmit');
    const reasonEl = document.getElementById('detailModerationReason');

    document.querySelectorAll('.js-detail-moderation').forEach(function (btn) {
        btn.addEventListener('click', function () {
            form.setAttribute('action', btn.dataset.action || '');
            titleEl.textContent = btn.dataset.title || 'Update Candidate Status';
            submitBtn.textContent = btn.dataset.submitLabel || 'Confirm';
            submitBtn.className = 'btn btn-sm ' + (btn.dataset.submitClass || 'btn-danger');
            if (reasonEl) reasonEl.value = '';
        });
    });
});
</script>
@endpush
