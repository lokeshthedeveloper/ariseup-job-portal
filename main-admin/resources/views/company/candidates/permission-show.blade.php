@extends('company.layouts.app')

@section('title', $candidate['fullname'] ?? 'Authorized Candidate')
@section('page-title', $candidate['fullname'] ?? 'Authorized Candidate')
@section('page-subtitle', $candidate['headline'] ?? 'Cross-Tenant Authorized Resume View')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('company.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('company.candidates.discover') }}">Discover &amp; Requests</a></li>
    <li class="breadcrumb-item active" aria-current="page">Candidate Profile</li>
@endsection

@section('page-actions')
    <a href="{{ route('company.candidates.discover') }}" class="btn btn-outline-secondary btn-sm">Back to Discovery</a>
@endsection

@section('content')
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Approved Access Summary</h5>
        <span class="badge bg-success">{{ $permission['status'] }}</span>
    </div>
    <div class="card-body row g-3">
        <div class="col-md-6">
            <p class="mb-1"><strong>Name:</strong> {{ $candidate['fullname'] }}</p>
            <p class="mb-1"><strong>Email:</strong> {{ $candidate['email'] ?? 'Not shared by candidate' }}</p>
            <p class="mb-1"><strong>Mobile:</strong> {{ $candidate['mobile_number'] ?? 'Not shared by candidate' }}</p>
            <p class="mb-0"><strong>Location:</strong> {{ $candidate['location'] ?: '—' }}</p>
        </div>
        <div class="col-md-6">
            <p class="mb-1"><strong>Experience:</strong> {{ $candidate['total_experience_years'] ?? 0 }} yrs</p>
            <p class="mb-1"><strong>Industry:</strong> {{ $candidate['industry'] ?: '—' }}</p>
            <p class="mb-0"><strong>Access Expires:</strong> {{ $permission['expires_at'] ? \Illuminate\Support\Carbon::parse($permission['expires_at'])->format('d M Y H:i') : 'No expiration' }}</p>
        </div>
        @if(!empty($candidate['summary']))
            <div class="col-12 border-top pt-3">
                <p class="mb-0 text-muted">{{ $candidate['summary'] }}</p>
            </div>
        @endif
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Inline Resume Preview</h5>
        <span class="small text-muted">Private streaming viewer &middot; no public storage URL exposed</span>
    </div>
    <div class="card-body">
        @if($permission['access_preview_permission'])
            <div class="border rounded overflow-hidden bg-light" style="height: 620px;">
                <iframe
                    src="{{ route('company.candidates.permission-preview', $permissionId) }}#toolbar=0"
                    title="Authorized Candidate Resume Preview"
                    class="w-100 h-100 border-0"
                ></iframe>
            </div>
        @else
            <div class="alert alert-warning mb-0">
                You do not have permission to view this resume preview.
            </div>
        @endif
    </div>
</div>
@endsection
