@extends('company.layouts.app')

@section('title', ($employee->fullname ?? 'Candidate') . ' - ' . config('app.name'))
@section('page-title', 'Candidate Profile Details')

@section('content')
<div class="dashboard-widg-bar d-block">
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <div class="d-flex align-items-center gap-2">
                    <h4 class="mb-0">{{ $employee->fullname }}</h4>
                    <span class="badge bg-{{ $membership->isActive() ? 'success' : ($membership->isPending() ? 'warning text-dark' : ($membership->isRejected() ? 'danger' : 'secondary')) }} text-capitalize">
                        {{ $membership->approval_status ?? 'approved' }}
                    </span>
                </div>
                <small class="text-muted">{{ $profile?->headline ?? 'Candidate Profile' }} • {{ $membership->employee_code }}</small>
            </div>
            <div class="d-flex gap-2">
                @canFeature('employee_management.edit')
                    @if(!$membership->isActive())
                        <form action="{{ route('company.employees.approve', $membership) }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-success btn-sm">Approve Candidate</button>
                        </form>
                    @endif
                    @if($membership->isPending())
                        <form action="{{ route('company.employees.reject', $membership) }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger btn-sm">Reject</button>
                        </form>
                    @endif
                @endcanFeature
                @canFeature('employee_management.suspend')
                    @if($membership->isActive())
                        <form action="{{ route('company.employees.suspend', $membership) }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary btn-sm">Suspend</button>
                        </form>
                    @endif
                @endcanFeature
                <a href="{{ route('company.employees.index') }}" class="btn btn-outline-secondary btn-sm">Back to Candidates</a>
            </div>
        </div>
        <div class="card-body row g-4">
            <div class="col-md-6">
                <h6 class="text-uppercase text-muted small">Contact & Availability</h6>
                <p class="mb-1"><strong>Email:</strong> {{ $employee->email }}</p>
                <p class="mb-1"><strong>Phone:</strong> {{ $employee->mobile_number }}</p>
                <p class="mb-1"><strong>Location:</strong> {{ collect([$profile?->address_line, $profile?->city?->name, $profile?->state?->name])->filter()->implode(', ') ?: 'Not set' }}</p>
                <p class="mb-1"><strong>Experience:</strong> {{ $profile?->total_experience_years ?? 0 }} yrs {{ $profile?->total_experience_months ?? 0 }} mos</p>
                <p class="mb-0"><strong>Availability:</strong> {{ $profile?->availability_status ?? 'Not specified' }}</p>
            </div>
            <div class="col-md-6">
                <h6 class="text-uppercase text-muted small">Resume & Public URL</h6>
                @if($canViewResume && $profile?->resume_file_path)
                    <p class="mb-2">
                        <a href="{{ asset('storage/' . ltrim($profile->resume_file_path, '/')) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                            <i class="fa-solid fa-file-arrow-down me-1"></i> Download Resume ({{ $profile->resume_file_name }})
                        </a>
                    </p>
                @else
                    <p class="text-muted small mb-2">No resume uploaded or resume viewing disabled by permissions.</p>
                @endif
                @if($profile?->is_public_profile && $profile?->public_slug)
                    <p class="mb-0"><strong>Public URL:</strong> <code>/@{{ $profile->public_slug }}</code></p>
                @endif
            </div>
            @if($profile?->summary)
                <div class="col-12 border-top pt-3">
                    <h6>Professional Summary</h6>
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
                        <span class="badge bg-primary me-1 mb-1">{{ $sk->skill_name }} ({{ $sk->experience_years }}y)</span>
                    @empty
                        <p class="text-muted small mb-0">No skills added.</p>
                    @endforelse
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header"><h5 class="mb-0">Employment & Education</h5></div>
                <div class="card-body">
                    @foreach($employments as $emp)
                        <div class="mb-2">
                            <strong>{{ $emp->designation_name }}</strong> at {{ $emp->organization_name }}
                            <div class="small text-muted">{{ $emp->start_date?->format('M Y') }} - {{ $emp->end_date?->format('M Y') ?? 'Present' }}</div>
                        </div>
                    @endforeach
                    @foreach($educations as $ed)
                        <div class="mb-1">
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
</div>
@endsection
