@extends('company.layouts.app')

@section('title', 'Discover Candidates & Access Requests')
@section('page-title', 'Discover Candidates & Resume Requests')
@section('page-subtitle', 'Search consented candidates across verified companies using parsed resume text and request resume access.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('company.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('company.employees.index') }}">Candidates</a></li>
    <li class="breadcrumb-item active" aria-current="page">Discover &amp; Requests</li>
@endsection

@section('content')
@if(! $discoveryEnabled)
    <div class="alert alert-warning mb-4">
        {{ $disabledReason ?? 'Cross-tenant candidate discovery is currently disabled.' }}
    </div>
@else
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('company.candidates.discover') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Full-Text Resume Keyword</label>
                <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="e.g. Laravel, Kubernetes, Fintech">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Normalized Skills</label>
                <input type="text" name="skills" value="{{ request('skills') }}" class="form-control form-control-sm" placeholder="e.g. React, PostgreSQL">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Education</label>
                <input type="text" name="education" value="{{ request('education') }}" class="form-control form-control-sm" placeholder="e.g. Bachelor of Technology">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Min Experience (Yrs)</label>
                <input type="number" name="min_experience" min="0" value="{{ request('min_experience') }}" class="form-control form-control-sm" placeholder="0">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary w-100">Discover</button>
                <a href="{{ route('company.candidates.discover') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header"><h5 class="mb-0">Discoverable Candidates (Masked Until Approved)</h5></div>
    <div class="card-body">
        @if($candidates->isEmpty())
            @include('company.components.empty-state', [
                'icon' => 'fa-user-shield',
                'title' => 'No matching discoverable candidates',
                'description' => 'Only candidates who granted cross-tenant discovery consent appear here.',
            ])
        @else
            <div class="row g-3">
                @foreach($candidates as $cand)
                    <div class="col-md-6">
                        <div class="card h-100 border">
                            <div class="card-body d-flex flex-column justify-content-between">
                                <div>
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                        <div>
                                            <h6 class="mb-0 fw-semibold">{{ $cand['display_name'] }}</h6>
                                            <small class="text-muted">{{ $cand['headline'] }}</small>
                                        </div>
                                        <span class="badge bg-{{ $cand['permission_status'] === 'APPROVED' ? 'success' : ($cand['permission_status'] === 'PENDING' ? 'warning text-dark' : 'secondary') }}">
                                            {{ $cand['permission_status'] }}
                                        </span>
                                    </div>
                                    <div class="small text-muted mb-2">
                                        Experience: {{ $cand['total_experience_years'] ?? 0 }} yrs &middot;
                                        Location: {{ $cand['location'] ?: 'Hidden' }}
                                    </div>
                                    @if(!empty($cand['skills']))
                                        <div class="mb-2">
                                            @foreach(array_slice($cand['skills'], 0, 6) as $skill)
                                                <span class="badge bg-light text-dark border me-1">{{ $skill }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                    @if(!empty($cand['educations']))
                                        <div class="small text-muted mb-2">
                                            Education: {{ implode(', ', array_slice($cand['educations'], 0, 3)) }}
                                        </div>
                                    @endif
                                </div>

                                <div class="pt-2 border-top d-flex flex-wrap gap-2 align-items-center">
                                    @if($cand['can_request_access'])
                                        <form method="POST" action="{{ route('company.candidates.request-access', $cand['candidate_id']) }}" class="d-flex flex-wrap gap-2 w-100">
                                            @csrf
                                            <input type="text" name="request_reason" class="form-control form-control-sm" placeholder="Optional reason (e.g. Backend Role)" style="flex: 1 1 180px;">
                                            <button type="submit" class="btn btn-sm btn-primary">Request Resume Access</button>
                                        </form>
                                    @elseif($cand['permission_status'] === 'APPROVED' && $cand['permission_id'])
                                        <a href="{{ route('company.candidates.permission-show', $cand['permission_id']) }}" class="btn btn-sm btn-success">
                                            Open Candidate &amp; Resume
                                        </a>
                                    @else
                                        <span class="small text-muted">Status: {{ $cand['permission_status'] }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            @if($candidates->hasPages())
                <div class="mt-3">{{ $candidates->links() }}</div>
            @endif
        @endif
    </div>
</div>
@endif

<div class="card">
    <div class="card-header"><h5 class="mb-0">Sent Resume Access Requests</h5></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Candidate</th>
                    <th>Status</th>
                    <th>Reason</th>
                    <th>Expires At</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($sentRequests as $req)
                    @php
                        $perm = $req->permission;
                        $isActive = $perm && $perm->isCurrentlyActive();
                    @endphp
                    <tr>
                        <td>
                            {{ $isActive && $perm->access_profile ? $req->candidate?->fullname : (($req->candidate?->first_name ?: 'Candidate') . ' #' . $req->candidate_id) }}
                        </td>
                        <td>
                            <span class="badge bg-{{ $req->status === 'APPROVED' ? 'success' : ($req->status === 'PENDING' ? 'warning text-dark' : 'secondary') }}">
                                {{ $req->status }}
                            </span>
                        </td>
                        <td class="small text-muted">{{ $req->request_reason ?: '—' }}</td>
                        <td class="small text-muted">{{ $perm?->expires_at?->format('d M Y H:i') ?? 'No expiry' }}</td>
                        <td class="text-end">
                            @if($isActive)
                                <a href="{{ route('company.candidates.permission-show', $perm->id) }}" class="btn btn-sm btn-outline-primary py-0 px-2">View &amp; Preview</a>
                            @else
                                <span class="small text-muted">Locked</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No resume access requests sent yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
