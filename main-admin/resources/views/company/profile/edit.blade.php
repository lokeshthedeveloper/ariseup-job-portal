@extends('company.layouts.app')

@section('title', 'Edit Profile - ' . config('app.name'))
@section('page-title', 'Company Profile & Branding')
@section('page-subtitle', 'Update business details, logo scale, portal mode, and cross-company onboarding preferences.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('company.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Company Profile</li>
@endsection

@section('content')
@php
    $canEditProfile = \Illuminate\Support\Facades\Blade::check('canFeature', 'company_profile.edit');
    $selectedLogoSize = old('logo_size', $tenantSetting->logo_size ?? 'medium');
    $social = $company->social_media_links ?? [];
@endphp

@if(!$canEditProfile)
    <div class="alert alert-info mb-4">
        <i class="fa-solid fa-lock me-1"></i> You have read-only access to company profile settings. Contact an administrator with <code>company_profile.edit</code> permission to make changes.
    </div>
@endif

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <h5 class="mb-0">Edit Company Profile</h5>
            <small class="text-muted">Fields apply to {{ $company->name }}'s white-label portal and admin records.</small>
        </div>
    </div>
    <div class="card-body p-4">
        <form action="{{ route('company.profile.update') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <fieldset @disabled(!$canEditProfile)>
                <h6 class="fw-semibold text-uppercase text-muted small mb-3">Basic Information</h6>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="name" class="form-label">Account / Organization Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name"
                               name="name" value="{{ old('name', $company->name) }}" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="company_type" class="form-label">Account Type</label>
                        <select name="company_type" id="company_type" class="form-select @error('company_type') is-invalid @enderror">
                            @foreach(\App\Models\Company::accountTypeMeta() as $typeKey => $typeMeta)
                                <option value="{{ $typeKey }}" @selected(old('company_type', $company->company_type ?? 'company') === $typeKey)>{{ $typeMeta['label'] }}</option>
                            @endforeach
                        </select>
                        @error('company_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label for="industry_id" class="form-label">Industry</label>
                        @php
                            $profileIndustryId = old('industry_id', $company->industry_id ?? optional(($industries ?? collect())->firstWhere('name', $company->industry))->id);
                        @endphp
                        <x-searchable-select
                            id="industry_id"
                            name="industry_id"
                            :options="$industries ?? []"
                            :value="$profileIndustryId"
                            empty-label="Select Industry"
                            placeholder="Search & select industry..."
                            :select-class="$errors->has('industry_id') ? 'is-invalid' : ''"
                        />
                        @error('industry_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label for="website" class="form-label">Website</label>
                        <input type="url" class="form-control @error('website') is-invalid @enderror" id="website"
                               name="website" value="{{ old('website', $company->website) }}" placeholder="https://example.com">
                        @error('website')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label for="portal_mode" class="form-label">Portal Mode</label>
                        <select name="portal_mode" id="portal_mode" class="form-select @error('portal_mode') is-invalid @enderror">
                            <option value="corporate_erp" @selected(old('portal_mode', $company->portal_mode) === 'corporate_erp')>Corporate ERP (English Only)</option>
                            <option value="hyperlocal_services" @selected(old('portal_mode', $company->portal_mode) === 'hyperlocal_services')>Hyperlocal Home Services (EN + HI)</option>
                            <option value="hybrid" @selected(old('portal_mode', $company->portal_mode) === 'hybrid')>Hybrid (Corporate + Hyperlocal EN/HI)</option>
                        </select>
                        @error('portal_mode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="mb-3">
                    <label for="about_us" class="form-label">About</label>
                    <textarea class="form-control @error('about_us') is-invalid @enderror" id="about_us" name="about_us" rows="3" maxlength="1000" placeholder="Brief summary (max 1000 characters)">{{ old('about_us', $company->about_us) }}</textarea>
                    <div class="form-text">Maximum 1000 characters.</div>
                    @error('about_us')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="row g-3 mb-3 align-items-start">
                    <div class="col-md-7">
                        <label for="logo" class="form-label">Company Logo</label>
                        @if ($company->logo_url)
                            <div class="mb-2 d-flex align-items-center gap-3">
                                <img src="{{ $company->logo_url }}" alt="Current Logo" class="img-thumbnail" style="max-height: 84px;">
                                <label class="form-check-label small text-danger d-flex align-items-center gap-1">
                                    <input type="checkbox" class="form-check-input" name="remove_logo" value="1">
                                    Remove current logo
                                </label>
                            </div>
                        @endif
                        <input type="file" class="form-control @error('logo') is-invalid @enderror" id="logo"
                               name="logo" accept="image/png,image/jpeg,image/jpg,image/gif,image/svg+xml,image/webp">
                        @error('logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-5">
                        <label for="logo_size" class="form-label">Logo Display Size</label>
                        <select name="logo_size" id="logo_size" class="form-select @error('logo_size') is-invalid @enderror">
                            <option value="small" @selected($selectedLogoSize === 'small')>Small (Compact Header &amp; Cards)</option>
                            <option value="medium" @selected($selectedLogoSize === 'medium')>Medium (Standard Balanced)</option>
                            <option value="large" @selected($selectedLogoSize === 'large')>Large (Prominent Brand Showcase)</option>
                        </select>
                        <div class="form-text">Controls logo display scale across portal headers, footers, and company sections.</div>
                        @error('logo_size')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="company_email" class="form-label">Email</label>
                        <input type="email" class="form-control @error('company_email') is-invalid @enderror"
                               id="company_email" name="company_email"
                               value="{{ old('company_email', $company->company_email) }}">
                        @error('company_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="phone" class="form-label">Mobile Number</label>
                        <input type="text" class="form-control @error('phone') is-invalid @enderror"
                               id="phone" name="phone" value="{{ old('phone', $company->phone) }}">
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="mb-3">
                    <label for="address" class="form-label">Address</label>
                    <textarea class="form-control @error('address') is-invalid @enderror" id="address" name="address" rows="2">{{ old('address', $company->address) }}</textarea>
                    @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="city" class="form-label">City</label>
                        <input type="text" class="form-control @error('city') is-invalid @enderror"
                               id="city" name="city" value="{{ old('city', $company->city) }}">
                        @error('city')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label for="state" class="form-label">State</label>
                        <input type="text" class="form-control @error('state') is-invalid @enderror"
                               id="state" name="state" value="{{ old('state', $company->state) }}">
                        @error('state')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label for="country" class="form-label">Country</label>
                        <input type="text" class="form-control @error('country') is-invalid @enderror"
                               id="country" name="country" value="{{ old('country', $company->country) }}">
                        @error('country')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <hr class="my-4">

                <h6 class="fw-semibold text-uppercase text-muted small mb-3">Social Media Links</h6>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="facebook" class="form-label">Facebook</label>
                        <input type="url" class="form-control @error('facebook') is-invalid @enderror"
                               id="facebook" name="facebook"
                               value="{{ old('facebook', $social['facebook'] ?? '') }}"
                               placeholder="https://facebook.com/...">
                        @error('facebook')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="linkedin" class="form-label">LinkedIn</label>
                        <input type="url" class="form-control @error('linkedin') is-invalid @enderror"
                               id="linkedin" name="linkedin"
                               value="{{ old('linkedin', $social['linkedin'] ?? '') }}"
                               placeholder="https://linkedin.com/...">
                        @error('linkedin')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="youtube" class="form-label">YouTube</label>
                        <input type="url" class="form-control @error('youtube') is-invalid @enderror"
                               id="youtube" name="youtube" value="{{ old('youtube', $social['youtube'] ?? '') }}"
                               placeholder="https://youtube.com/...">
                        @error('youtube')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="twitter" class="form-label">Twitter / X</label>
                        <input type="url" class="form-control @error('twitter') is-invalid @enderror"
                               id="twitter" name="twitter" value="{{ old('twitter', $social['twitter'] ?? '') }}"
                               placeholder="https://twitter.com/...">
                        @error('twitter')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                @canFeature('shared_network_pool.share_to_pool')
                    <hr class="my-4">
                    <h6 class="fw-semibold text-uppercase text-muted small mb-2">Hybrid Resource Sharing Pool (Opt-In)</h6>
                    <p class="small text-muted mb-3">
                        Share jobs or anonymized candidate talent across approved partner portals, or consume shared partner openings cleanly with candidate consent.
                    </p>
                    <div class="row g-3 mb-2">
                        <div class="col-md-4">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="share_jobs_pool" name="share_jobs_pool" value="1" @checked(old('share_jobs_pool', $company->share_jobs_pool))>
                                <label class="form-check-label small" for="share_jobs_pool">Publish jobs marked "Shared Network" to partner portals</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="access_shared_jobs" name="access_shared_jobs" value="1" @checked(old('access_shared_jobs', $company->access_shared_jobs))>
                                <label class="form-check-label small" for="access_shared_jobs">Display shared partner jobs on our portal</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="share_candidate_pool" name="share_candidate_pool" value="1" @checked(old('share_candidate_pool', $company->share_candidate_pool))>
                                <label class="form-check-label small" for="share_candidate_pool">Allow consented candidate profiles in partner pool</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="access_shared_candidates" name="access_shared_candidates" value="1" @checked(old('access_shared_candidates', $company->access_shared_candidates))>
                                <label class="form-check-label small" for="access_shared_candidates">Allow employers to search anonymized shared candidates</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="share_referral_pool" name="share_referral_pool" value="1" @checked(old('share_referral_pool', $company->share_referral_pool))>
                                <label class="form-check-label small" for="share_referral_pool">Allow partner network referrals</label>
                            </div>
                        </div>
                    </div>
                @endcanFeature

                <hr class="my-4">

                <h6 class="fw-semibold text-uppercase text-muted small mb-2">Candidate Onboarding &amp; Approval</h6>
                <p class="small text-muted mb-3">
                    When enabled, newly registered or linked candidates stay in the pending queue until approved against your subscription's approved-candidate quota.
                </p>
                <div class="form-check mb-3">
                    <input type="checkbox" class="form-check-input" id="require_candidate_approval" name="require_candidate_approval" value="1" @checked(old('require_candidate_approval', $company->require_candidate_approval))>
                    <label class="form-check-label" for="require_candidate_approval">Require Company Admin approval before new candidates can access the portal</label>
                </div>
                <div style="max-width: 380px;">
                    <label for="candidate_privacy_mode" class="form-label">Cross-Company Talent Network Visibility</label>
                    <select name="candidate_privacy_mode" id="candidate_privacy_mode" class="form-select">
                        <option value="private" @selected(old('candidate_privacy_mode', $company->candidate_privacy_mode) === 'private')>Private (Internal Pool Only)</option>
                        <option value="network_discoverable" @selected(old('candidate_privacy_mode', $company->candidate_privacy_mode) === 'network_discoverable')>Network Discoverable (Masked Until Unlocked)</option>
                        <option value="contact_restricted" @selected(old('candidate_privacy_mode', $company->candidate_privacy_mode) === 'contact_restricted')>Contact Restricted (No Direct Contact)</option>
                        <option value="network_allowed" @selected(old('candidate_privacy_mode', $company->candidate_privacy_mode) === 'network_allowed')>Network Access Allowed (Subject to Candidate Consent)</option>
                    </select>
                </div>

                <hr class="my-4">

                <h6 class="fw-semibold text-uppercase text-muted small mb-2">Social Login &amp; Cross-Tenant Discovery Settings</h6>
                <p class="small text-muted mb-3">
                    Control which login methods appear on your tenant portal and whether your team can discover and request resumes from external consented candidates. Super Admin global disables cannot be overridden here.
                </p>
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="form-check form-switch">
                            <input type="checkbox" class="form-check-input" id="enable_google_login" name="enable_google_login" value="1"
                                @checked(old('enable_google_login', ($globalAuthFlags['google'] ?? true) && ($company->enable_google_login ?? true)))
                                @disabled(!($globalAuthFlags['google'] ?? true))>
                            <label class="form-check-label small" for="enable_google_login">
                                Enable Google Login
                                @if(!($globalAuthFlags['google'] ?? true))
                                    <span class="badge bg-secondary ms-1">Disabled by Super Admin</span>
                                @endif
                            </label>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-check form-switch">
                            <input type="checkbox" class="form-check-input" id="enable_linkedin_login" name="enable_linkedin_login" value="1"
                                @checked(old('enable_linkedin_login', ($globalAuthFlags['linkedin'] ?? true) && ($company->enable_linkedin_login ?? true)))
                                @disabled(!($globalAuthFlags['linkedin'] ?? true))>
                            <label class="form-check-label small" for="enable_linkedin_login">
                                Enable LinkedIn Login
                                @if(!($globalAuthFlags['linkedin'] ?? true))
                                    <span class="badge bg-secondary ms-1">Disabled by Super Admin</span>
                                @endif
                            </label>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-check form-switch">
                            <input type="checkbox" class="form-check-input" id="enable_email_password_login" name="enable_email_password_login" value="1"
                                @checked(old('enable_email_password_login', ($globalAuthFlags['email_password'] ?? true) && ($company->enable_email_password_login ?? true)))
                                @disabled(!($globalAuthFlags['email_password'] ?? true))>
                            <label class="form-check-label small" for="enable_email_password_login">
                                Enable Email / Password Login
                                @if(!($globalAuthFlags['email_password'] ?? true))
                                    <span class="badge bg-secondary ms-1">Disabled by Super Admin</span>
                                @endif
                            </label>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-check form-switch">
                            <input type="checkbox" class="form-check-input" id="enable_candidate_discovery" name="enable_candidate_discovery" value="1"
                                @checked(old('enable_candidate_discovery', ($globalAuthFlags['discovery'] ?? true) && ($company->enable_candidate_discovery ?? true)))
                                @disabled(!($globalAuthFlags['discovery'] ?? true))>
                            <label class="form-check-label small" for="enable_candidate_discovery">Enable Cross-Tenant Candidate Discovery</label>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-check form-switch">
                            <input type="checkbox" class="form-check-input" id="allow_resume_access_requests" name="allow_resume_access_requests" value="1"
                                @checked(old('allow_resume_access_requests', ($globalAuthFlags['discovery'] ?? true) && ($company->allow_resume_access_requests ?? true)))
                                @disabled(!($globalAuthFlags['discovery'] ?? true))>
                            <label class="form-check-label small" for="allow_resume_access_requests">Allow Sending Resume Access Requests</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-check form-switch">
                            <input type="checkbox" class="form-check-input" id="allow_candidate_sharing_options" name="allow_candidate_sharing_options" value="1"
                                @checked(old('allow_candidate_sharing_options', ($globalAuthFlags['discovery'] ?? true) && ($company->allow_candidate_sharing_options ?? false)))
                                @disabled(!($globalAuthFlags['discovery'] ?? true))>
                            <label class="form-check-label small" for="allow_candidate_sharing_options">
                                Give Candidates Resume &amp; Profile Privacy Sharing Options
                                <span class="d-block text-muted fw-normal" style="font-size: 0.78rem;">
                                    Default is Private Only. When turned ON, candidates can switch from Private to Discoverable or Selected Companies inside their Profile.
                                </span>
                            </label>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label for="resume_access_duration_days" class="form-label small mb-1">Requested Access Duration (Days)</label>
                        <input type="number" min="1" max="365" class="form-control form-control-sm" id="resume_access_duration_days" name="resume_access_duration_days"
                            value="{{ old('resume_access_duration_days', $company->resume_access_duration_days ?? 30) }}">
                    </div>
                </div>
            </fieldset>

            @if($canEditProfile)
                <div class="mt-4 text-end border-top pt-3">
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            @endif
        </form>
    </div>
</div>
@endsection
