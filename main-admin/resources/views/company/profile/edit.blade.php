@extends('company.layouts.app')

@section('title', 'Edit Profile - ' . config('app.name'))
@section('page-title', 'Edit Profile')

@section('content')
    <div class="row">
        <div class="col-xl-12 col-lg-12 col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">Edit Company Profile</h4>
                </div>
                <div class="card-body p-4">
                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    <form action="{{ route('company.profile.update') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <h5 class="mb-3">Basic Information</h5>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="name" class="form-label">Company Name</label>
                                <input type="text" class="form-control @error('name') is-invalid @enderror" id="name"
                                    name="name" value="{{ old('name', $company->name) }}" required>
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="portal_mode" class="form-label">Portal Mode</label>
                                <select name="portal_mode" id="portal_mode" class="form-select">
                                    <option value="corporate_erp" {{ old('portal_mode', $company->portal_mode) === 'corporate_erp' ? 'selected' : '' }}>Corporate ERP (English Only)</option>
                                    <option value="hyperlocal_services" {{ old('portal_mode', $company->portal_mode) === 'hyperlocal_services' ? 'selected' : '' }}>Hyperlocal Home Services (EN + HI)</option>
                                    <option value="hybrid" {{ old('portal_mode', $company->portal_mode) === 'hybrid' ? 'selected' : '' }}>Hybrid (Corporate + Hyperlocal EN/HI)</option>
                                </select>
                            </div>
                        </div>

                        <div class="row align-items-start">
                            <div class="col-md-7 mb-3">
                                <label for="logo" class="form-label">Company Logo</label>
                                @if ($company->logo_url)
                                    <div class="mb-2 d-flex align-items-center gap-3">
                                        <img src="{{ $company->logo_url }}" alt="Current Logo" class="img-thumbnail"
                                            style="max-height: 90px;">
                                        <label class="form-check-label small text-danger d-flex align-items-center gap-1">
                                            <input type="checkbox" class="form-check-input" name="remove_logo" value="1">
                                            Remove current logo
                                        </label>
                                    </div>
                                @endif
                                <input type="file" class="form-control @error('logo') is-invalid @enderror" id="logo"
                                    name="logo" accept="image/png,image/jpeg,image/jpg,image/gif,image/svg+xml,image/webp">
                                @error('logo')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-5 mb-3">
                                <label for="logo_size" class="form-label">Logo Display Size</label>
                                @php
                                    $selectedLogoSize = old('logo_size', $tenantSetting->logo_size ?? 'medium');
                                @endphp
                                <select name="logo_size" id="logo_size" class="form-select @error('logo_size') is-invalid @enderror">
                                    <option value="small" {{ $selectedLogoSize === 'small' ? 'selected' : '' }}>Small (Compact Header &amp; Cards)</option>
                                    <option value="medium" {{ $selectedLogoSize === 'medium' ? 'selected' : '' }}>Medium (Standard Balanced)</option>
                                    <option value="large" {{ $selectedLogoSize === 'large' ? 'selected' : '' }}>Large (Prominent Brand Showcase)</option>
                                </select>
                                <div class="form-text">Controls logo display scale across portal headers, footers, and company sections.</div>
                                @error('logo_size')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="company_email" class="form-label">Email</label>
                                <input type="email" class="form-control @error('company_email') is-invalid @enderror"
                                    id="company_email" name="company_email"
                                    value="{{ old('company_email', $company->company_email) }}">
                                @error('company_email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label">Mobile Number</label>
                                <input type="text" class="form-control @error('phone') is-invalid @enderror"
                                    id="phone" name="phone" value="{{ old('phone', $company->phone) }}">
                                @error('phone')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="address" class="form-label">Address</label>
                            <textarea class="form-control @error('address') is-invalid @enderror" id="address" name="address" rows="2">{{ old('address', $company->address) }}</textarea>
                            @error('address')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="city" class="form-label">City</label>
                                <input type="text" class="form-control @error('city') is-invalid @enderror"
                                    id="city" name="city" value="{{ old('city', $company->city) }}">
                                @error('city')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="state" class="form-label">State</label>
                                <input type="text" class="form-control @error('state') is-invalid @enderror"
                                    id="state" name="state" value="{{ old('state', $company->state) }}">
                                @error('state')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="country" class="form-label">Country</label>
                                <input type="text" class="form-control @error('country') is-invalid @enderror"
                                    id="country" name="country" value="{{ old('country', $company->country) }}">
                                @error('country')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <hr class="my-4">

                        <h5 class="mb-3">Social Media</h5>
                        @php
                            $social = $company->social_media_links ?? [];
                        @endphp

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="facebook" class="form-label">Facebook</label>
                                <input type="url" class="form-control @error('facebook') is-invalid @enderror"
                                    id="facebook" name="facebook"
                                    value="{{ old('facebook', $social['facebook'] ?? '') }}"
                                    placeholder="https://facebook.com/...">
                                @error('facebook')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="linkedin" class="form-label">LinkedIn</label>
                                <input type="url" class="form-control @error('linkedin') is-invalid @enderror"
                                    id="linkedin" name="linkedin"
                                    value="{{ old('linkedin', $social['linkedin'] ?? '') }}"
                                    placeholder="https://linkedin.com/...">
                                @error('linkedin')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="youtube" class="form-label">YouTube</label>
                                <input type="url" class="form-control @error('youtube') is-invalid @enderror"
                                    id="youtube" name="youtube" value="{{ old('youtube', $social['youtube'] ?? '') }}"
                                    placeholder="https://youtube.com/...">
                                @error('youtube')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="twitter" class="form-label">Twitter</label>
                                <input type="url" class="form-control @error('twitter') is-invalid @enderror"
                                    id="twitter" name="twitter" value="{{ old('twitter', $social['twitter'] ?? '') }}"
                                    placeholder="https://twitter.com/...">
                                @error('twitter')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        @canFeature('shared_network_pool.share_to_pool')
                        <hr class="my-4">
                        <h5 class="mb-2">Hybrid Resource Sharing Pool (Opt-In)</h5>
                        <p class="small text-muted mb-3">
                            Share jobs or anonymized candidate talent across approved partner portals, or consume shared partner openings cleanly with candidate consent.
                        </p>
                        <div class="row g-2 mb-3">
                            <div class="col-md-4"><label class="form-check"><input type="checkbox" class="form-check-input" name="share_jobs_pool" value="1" {{ old('share_jobs_pool', $company->share_jobs_pool) ? 'checked' : '' }}> Publish jobs marked "Shared Network" to partner portals</label></div>
                            <div class="col-md-4"><label class="form-check"><input type="checkbox" class="form-check-input" name="access_shared_jobs" value="1" {{ old('access_shared_jobs', $company->access_shared_jobs) ? 'checked' : '' }}> Display shared partner jobs on our portal</label></div>
                            <div class="col-md-4"><label class="form-check"><input type="checkbox" class="form-check-input" name="share_candidate_pool" value="1" {{ old('share_candidate_pool', $company->share_candidate_pool) ? 'checked' : '' }}> Allow consented candidate profiles in partner pool</label></div>
                            <div class="col-md-4"><label class="form-check"><input type="checkbox" class="form-check-input" name="access_shared_candidates" value="1" {{ old('access_shared_candidates', $company->access_shared_candidates) ? 'checked' : '' }}> Allow our employers to search anonymized shared candidates</label></div>
                            <div class="col-md-4"><label class="form-check"><input type="checkbox" class="form-check-input" name="share_referral_pool" value="1" {{ old('share_referral_pool', $company->share_referral_pool) ? 'checked' : '' }}> Allow partner network referrals</label></div>
                        </div>
                        @endcanFeature

                        <hr class="my-4">
                        <h5 class="mb-2">Candidate Onboarding &amp; Approval</h5>
                        <p class="small text-muted mb-3">
                            When enabled, newly registered or linked candidates stay in the pending queue until approved against your subscription's approved-candidate quota.
                        </p>
                        <div class="form-check mb-3">
                            <input type="checkbox" class="form-check-input" id="require_candidate_approval" name="require_candidate_approval" value="1" {{ old('require_candidate_approval', $company->require_candidate_approval) ? 'checked' : '' }}>
                            <label class="form-check-label" for="require_candidate_approval">Require Company Admin approval before new candidates can access the portal</label>
                        </div>
                        <div class="mb-3" style="max-width: 360px;">
                            <label for="candidate_privacy_mode" class="form-label">Cross-Company Talent Network Visibility</label>
                            <select name="candidate_privacy_mode" id="candidate_privacy_mode" class="form-select">
                                <option value="private" {{ old('candidate_privacy_mode', $company->candidate_privacy_mode) === 'private' ? 'selected' : '' }}>Private (Internal Pool Only)</option>
                                <option value="network_discoverable" {{ old('candidate_privacy_mode', $company->candidate_privacy_mode) === 'network_discoverable' ? 'selected' : '' }}>Network Discoverable (Masked Until Unlocked)</option>
                                <option value="contact_restricted" {{ old('candidate_privacy_mode', $company->candidate_privacy_mode) === 'contact_restricted' ? 'selected' : '' }}>Contact Restricted (No Direct Contact)</option>
                                <option value="network_allowed" {{ old('candidate_privacy_mode', $company->candidate_privacy_mode) === 'network_allowed' ? 'selected' : '' }}>Network Access Allowed (Subject to Candidate Consent)</option>
                            </select>
                        </div>

                        <div class="mt-4 text-end">
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
