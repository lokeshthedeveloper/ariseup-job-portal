@extends('layouts.admin')

@section('title', 'Add New Company')

@section('content')
<div class="row mb-4">
    <div class="col-md-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('admin.companies.index') }}">Companies</a></li>
                <li class="breadcrumb-item active">Add New Company</li>
            </ol>
        </nav>
        <h2><i class="bi bi-plus-circle"></i> Add New Company</h2>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="POST" action="{{ route('admin.companies.store') }}" enctype="multipart/form-data">
            @csrf

            <div class="row">
                <!-- Account Credentials -->
                <div class="col-md-12 mb-4">
                    <h5 class="border-bottom pb-2"><i class="bi bi-person-lock"></i> Account Credentials</h5>
                </div>

                <div class="col-md-6 mb-3">
                    <label for="contact_name" class="form-label">Contact Person Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control @error('contact_name') is-invalid @enderror"
                           id="contact_name" name="contact_name" value="{{ old('contact_name') }}" required>
                    @error('contact_name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6 mb-3">
                    <label for="email" class="form-label">Login Email <span class="text-danger">*</span></label>
                    <input type="email" class="form-control @error('email') is-invalid @enderror"
                           id="email" name="email" value="{{ old('email') }}" required>
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6 mb-3">
                    <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                    <input type="password" class="form-control @error('password') is-invalid @enderror"
                           id="password" name="password" autocomplete="new-password" required>
                    <small class="text-muted">Minimum 8 characters</small>
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6 mb-3">
                    <label for="password_confirmation" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                    <input type="password" class="form-control" id="password_confirmation"
                           name="password_confirmation" autocomplete="new-password" required>
                </div>

                <div class="col-md-6 mb-3">
                    <label for="phone" class="form-label">Phone</label>
                    <input type="text" class="form-control @error('phone') is-invalid @enderror"
                           id="phone" name="phone" value="{{ old('phone') }}">
                    @error('phone')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Basic Information -->
                <div class="col-md-12 mb-4 mt-2">
                    <h5 class="border-bottom pb-2"><i class="bi bi-info-circle"></i> Basic Information</h5>
                </div>

                <div class="col-md-6 mb-3">
                    <label for="name" class="form-label">Company Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control @error('name') is-invalid @enderror"
                           id="name" name="name" value="{{ old('name') }}" required>
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6 mb-3">
                    <label for="logo" class="form-label">Company Logo</label>
                    <input type="file" class="form-control @error('logo') is-invalid @enderror"
                           id="logo" name="logo" accept="image/*">
                    @error('logo')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6 mb-3">
                    <label for="industry_id" class="form-label">Industry</label>
                    <x-searchable-select
                        id="industry_id"
                        name="industry_id"
                        :options="$industries ?? []"
                        :value="old('industry_id')"
                        empty-label="Select Industry"
                        placeholder="Search & select industry..."
                        :select-class="$errors->has('industry_id') ? 'is-invalid' : ''"
                    />
                    @error('industry_id')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6 mb-3">
                    <label for="company_size" class="form-label">Company Size</label>
                    <select class="form-control @error('company_size') is-invalid @enderror"
                            id="company_size" name="company_size">
                        <option value="">Select Size</option>
                        <option value="1-50" {{ old('company_size') == '1-50' ? 'selected' : '' }}>1-50 employees</option>
                        <option value="51-200" {{ old('company_size') == '51-200' ? 'selected' : '' }}>51-200 employees</option>
                        <option value="201-500" {{ old('company_size') == '201-500' ? 'selected' : '' }}>201-500 employees</option>
                        <option value="500+" {{ old('company_size') == '500+' ? 'selected' : '' }}>500+ employees</option>
                    </select>
                    @error('company_size')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6 mb-3">
                    <label for="location" class="form-label">Location</label>
                    <input type="text" class="form-control @error('location') is-invalid @enderror"
                           id="location" name="location" value="{{ old('location') }}">
                    @error('location')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6 mb-3">
                    <label for="website" class="form-label">Website</label>
                    <input type="url" class="form-control @error('website') is-invalid @enderror"
                           id="website" name="website" value="{{ old('website') }}">
                    @error('website')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-12 mb-4 mt-2">
                    <h5 class="border-bottom pb-2"><i class="bi bi-globe2"></i> Multi-Tenant &amp; Portal Settings</h5>
                </div>

                <div class="col-md-4 mb-3">
                    <label for="subdomain" class="form-label">Subdomain / Portal Host</label>
                    <input type="text" class="form-control @error('subdomain') is-invalid @enderror"
                           id="subdomain" name="subdomain" value="{{ old('subdomain') }}" placeholder="e.g. abc.local">
                    @error('subdomain')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-4 mb-3">
                    <label for="company_type" class="form-label">Account Type</label>
                    <select class="form-select" id="company_type" name="company_type">
                        @foreach(\App\Models\Company::accountTypeMeta() as $typeKey => $typeMeta)
                            <option value="{{ $typeKey }}" {{ old('company_type', 'company') === $typeKey ? 'selected' : '' }}>{{ $typeMeta['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4 mb-3">
                    <label for="approval_status" class="form-label">Approval Status</label>
                    <select class="form-select" id="approval_status" name="approval_status">
                        <option value="approved" {{ old('approval_status', 'approved') === 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="pending" {{ old('approval_status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    </select>
                </div>

                <div class="col-md-4 mb-3">
                    <label for="portal_mode" class="form-label">Portal Mode</label>
                    <select class="form-select" id="portal_mode" name="portal_mode">
                        <option value="corporate_erp" {{ old('portal_mode', 'corporate_erp') === 'corporate_erp' ? 'selected' : '' }}>Corporate / Consultancy ERP</option>
                        <option value="hyperlocal_services" {{ old('portal_mode') === 'hyperlocal_services' ? 'selected' : '' }}>Hyperlocal Home Services</option>
                        <option value="hybrid" {{ old('portal_mode') === 'hybrid' ? 'selected' : '' }}>Hybrid (Both)</option>
                    </select>
                </div>

                <div class="col-md-4 mb-3">
                    <label for="identity_mode" class="form-label">Candidate Identity Mode</label>
                    <select class="form-select" id="identity_mode" name="identity_mode">
                        <option value="network_profile" {{ old('identity_mode', 'network_profile') === 'network_profile' ? 'selected' : '' }}>Shared Verified Network Profile</option>
                        <option value="strict_isolated" {{ old('identity_mode') === 'strict_isolated' ? 'selected' : '' }}>Strict Isolated Profile</option>
                    </select>
                </div>

                <div class="col-md-4 mb-3 d-flex align-items-end">
                    <div>
                        <div class="form-check mb-1">
                            <input class="form-check-input" type="checkbox" id="allow_multiple_profiles_per_contact" name="allow_multiple_profiles_per_contact"
                                   value="1" {{ old('allow_multiple_profiles_per_contact') ? 'checked' : '' }}>
                            <label class="form-check-label" for="allow_multiple_profiles_per_contact">Allow Multiple Profiles Per Email/Phone</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="require_candidate_approval" name="require_candidate_approval"
                                   value="1" {{ old('require_candidate_approval') ? 'checked' : '' }}>
                            <label class="form-check-label" for="require_candidate_approval">Require Admin Approval for Candidate Signup</label>
                        </div>
                        <div class="form-check mt-1">
                            <input type="hidden" name="allow_company_subdomain" value="0">
                            <input class="form-check-input" type="checkbox" id="allow_company_subdomain" name="allow_company_subdomain"
                                   value="1" {{ old('allow_company_subdomain', true) ? 'checked' : '' }}>
                            <label class="form-check-label" for="allow_company_subdomain">Allow Company Subdomain</label>
                        </div>
                        <div class="form-check mt-1">
                            <input type="hidden" name="allow_custom_domain" value="0">
                            <input class="form-check-input" type="checkbox" id="allow_custom_domain" name="allow_custom_domain"
                                   value="1" {{ old('allow_custom_domain', true) ? 'checked' : '' }}>
                            <label class="form-check-label" for="allow_custom_domain">Allow Custom Domain</label>
                        </div>
                    </div>
                </div>

                <div class="col-md-12 mb-3">
                    <label for="description" class="form-label">Company Description</label>
                    <textarea class="form-control @error('description') is-invalid @enderror"
                              id="description" name="description" rows="3">{{ old('description') }}</textarea>
                    @error('description')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-12 mb-3">
                    <label for="about_us" class="form-label">About Us</label>
                    <textarea class="form-control @error('about_us') is-invalid @enderror"
                              id="about_us" name="about_us" rows="4">{{ old('about_us') }}</textarea>
                    @error('about_us')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Additional Information -->
                <div class="col-md-12 mb-4 mt-3">
                    <h5 class="border-bottom pb-2"><i class="bi bi-file-text"></i> Additional Information</h5>
                </div>

                <div class="col-md-12 mb-3">
                    <label for="employee_benefits" class="form-label">Employee Benefits</label>
                    <textarea class="form-control @error('employee_benefits') is-invalid @enderror"
                              id="employee_benefits" name="employee_benefits" rows="3">{{ old('employee_benefits') }}</textarea>
                    @error('employee_benefits')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-12 mb-3">
                    <label for="work_culture" class="form-label">Work Culture</label>
                    <textarea class="form-control @error('work_culture') is-invalid @enderror"
                              id="work_culture" name="work_culture" rows="3">{{ old('work_culture') }}</textarea>
                    @error('work_culture')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-12 mb-3">
                    <label for="application_process" class="form-label">Application Process</label>
                    <textarea class="form-control @error('application_process') is-invalid @enderror"
                              id="application_process" name="application_process" rows="3">{{ old('application_process') }}</textarea>
                    @error('application_process')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6 mb-3">
                    <label for="company_video" class="form-label">Company Video URL</label>
                    <input type="url" class="form-control @error('company_video') is-invalid @enderror"
                           id="company_video" name="company_video" value="{{ old('company_video') }}">
                    @error('company_video')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Status</label>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="is_active" name="is_active"
                               value="1" {{ old('is_active', true) ? 'checked' : '' }}>
                        <label class="form-check-label" for="is_active">
                            Active
                        </label>
                    </div>
                </div>

                <!-- Optional Fields -->
                <div class="col-md-12 mb-4 mt-3">
                    <h5 class="border-bottom pb-2"><i class="bi bi-three-dots"></i> Optional Information</h5>
                </div>

                <div class="col-md-12 mb-3">
                    <label for="notable_clients_projects" class="form-label">Notable Clients/Projects</label>
                    <textarea class="form-control @error('notable_clients_projects') is-invalid @enderror"
                              id="notable_clients_projects" name="notable_clients_projects" rows="3">{{ old('notable_clients_projects') }}</textarea>
                    @error('notable_clients_projects')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-12 mb-3">
                    <label for="employee_reviews" class="form-label">Employee Reviews/Testimonials</label>
                    <textarea class="form-control @error('employee_reviews') is-invalid @enderror"
                              id="employee_reviews" name="employee_reviews" rows="3">{{ old('employee_reviews') }}</textarea>
                    @error('employee_reviews')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-12 mb-3">
                    <label for="diversity_inclusion" class="form-label">Diversity & Inclusion Statement</label>
                    <textarea class="form-control @error('diversity_inclusion') is-invalid @enderror"
                              id="diversity_inclusion" name="diversity_inclusion" rows="3">{{ old('diversity_inclusion') }}</textarea>
                    @error('diversity_inclusion')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-12 mb-3">
                    <label for="legal_information" class="form-label">Legal Information</label>
                    <textarea class="form-control @error('legal_information') is-invalid @enderror"
                              id="legal_information" name="legal_information" rows="3">{{ old('legal_information') }}</textarea>
                    @error('legal_information')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-circle"></i> Create Company
                </button>
                <a href="{{ route('admin.companies.index') }}" class="btn btn-secondary">
                    <i class="bi bi-x-circle"></i> Cancel
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
