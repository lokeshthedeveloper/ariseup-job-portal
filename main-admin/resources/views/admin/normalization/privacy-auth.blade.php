@extends('layouts.admin')

@section('title', 'Social Login & Candidate Privacy Governance')
@section('page-title', 'Social Login & Candidate Privacy Settings')
@section('page-subtitle', 'Enforce global platform availability for authentication providers and cross-tenant candidate discovery.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Social Login &amp; Privacy</li>
@endsection

@section('content')
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h6 class="mb-0 fw-semibold">Global Platform Controls</h6>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.privacy-auth.update') }}" class="row g-4">
            @csrf
            <div class="col-md-6">
                <h6 class="text-uppercase text-muted small fw-semibold mb-3">Authentication Providers (Global Master Switch)</h6>
                <p class="small text-muted">
                    Companies cannot enable any provider that is globally disabled here.
                </p>
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" id="socialGoogle" name="social_google_enabled" value="1" @checked($settings['social_google_enabled'])>
                    <label class="form-check-label" for="socialGoogle">Enable Google OAuth Login Globally</label>
                </div>
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" id="socialLinkedin" name="social_linkedin_enabled" value="1" @checked($settings['social_linkedin_enabled'])>
                    <label class="form-check-label" for="socialLinkedin">Enable LinkedIn OAuth Login Globally</label>
                </div>
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" id="authEmailPassword" name="auth_email_password_enabled" value="1" @checked($settings['auth_email_password_enabled'])>
                    <label class="form-check-label" for="authEmailPassword">Enable Email &amp; Password Login / Registration Globally</label>
                </div>
            </div>

            <div class="col-md-6">
                <h6 class="text-uppercase text-muted small fw-semibold mb-3">Cross-Tenant Resume Sharing Governance</h6>
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" id="discoveryGlobal" name="candidate_cross_tenant_discovery_enabled" value="1" @checked($settings['candidate_cross_tenant_discovery_enabled'])>
                    <label class="form-check-label" for="discoveryGlobal">Allow Cross-Tenant Candidate Discovery &amp; Resume Access Requests</label>
                </div>
                <div style="max-width: 280px;">
                    <label for="defaultAccessDays" class="form-label small fw-semibold">Default Approved Resume Access Expiry (Days)</label>
                    <input type="number" id="defaultAccessDays" name="default_resume_access_days" min="1" max="365" class="form-control form-control-sm" value="{{ $settings['default_resume_access_days'] }}">
                </div>
            </div>

            <div class="col-12 border-top pt-3 text-end">
                <button type="submit" class="btn btn-primary btn-sm px-4">Save Global Governance Settings</button>
            </div>
        </form>
    </div>
</div>
@endsection
