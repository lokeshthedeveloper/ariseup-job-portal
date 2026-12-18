@extends('layouts.frontend')

@section('title', 'Account Registration - ' . config('app.name'))
@section('meta_description', 'Register your account and launch your white-label portal in minutes')
@section('body-class', 'company-registration-page')

@section('content')

    @include('includes.page-banner', [
        'title' => 'Register Your Account',
        'subtitle' => 'Launch your white-label recruitment portal in minutes with automated domain & team setup.',
        'breadcrumbs' => [
            ['label' => 'Home', 'url' => route('home')],
            ['label' => 'Registration'],
        ],
    ])

    <!-- Registration Form Start -->
    <section class="saas-inner-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-xl-8 col-lg-9 col-md-12">
                    <div class="saas-auth-card" data-aos="fade-up" data-aos-delay="100">

                        <!-- Header -->
                        <div class="form-heads text-center mb-4">
                            <h3>{{ $initialStep > 1 ? 'Complete Account Details' : 'Create Your Account' }}</h3>
                            <p class="text-muted">
                                {{ $initialStep > 1 ? 'Review or complete your account details below' : 'Start hiring and managing talent in minutes' }}
                            </p>
                        </div>

                        <!-- Progress Steps -->
                        <div class="steps-progress mb-4">
                            <div class="d-flex justify-content-between">
                                <div class="step-item {{ $initialStep === 1 ? 'active' : 'completed' }}" data-step="1" role="button" onclick="goToStep(1)">
                                    <div class="step-circle">1</div>
                                    <span class="step-label">Contact Info</span>
                                </div>
                                <div class="step-item {{ $initialStep === 2 ? 'active' : '' }}" data-step="2" role="button" onclick="goToStep(2)">
                                    <div class="step-circle">2</div>
                                    <span class="step-label">Account Details</span>
                                </div>
                            </div>
                        </div>

                        <!-- Alert Messages -->
                        <div id="alertMessage" class="alert alert-dismissible fade" style="display: none;" role="alert">
                            <span id="alertText"></span>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>

                        <!-- Registration Form -->
                        <form id="registrationForm" class="registration-form" novalidate>

                            <!-- Step 1: Contact Information -->
                            <div class="form-step {{ $initialStep === 1 ? 'active' : '' }}" id="step1">
                                <h5 class="mb-4">Contact &amp; Login Information</h5>
                                <div class="form-float d-flex flex-column gap-3">

                                    <div class="form-group mb-0">
                                        <label class="form-label" for="contact_name">Full Name<span class="text-danger">*</span></label>
                                        <input type="text" id="contact_name" name="contact_name" class="form-control"
                                            placeholder="Enter your full name"
                                            value="{{ old('contact_name', $pendingCompany?->contact_name) }}" required>
                                        <div class="error-message text-danger small mt-1"></div>
                                    </div>

                                    <div class="form-group mb-0">
                                        <label class="form-label" for="email">Email Address<span class="text-danger">*</span></label>
                                        <input type="email" id="email" name="email" class="form-control"
                                            placeholder="your.email@company.com"
                                            value="{{ old('email', $pendingCompany?->email) }}" required>
                                        <small class="form-text text-muted">We'll send an OTP to this email for verification</small>
                                        <div class="error-message text-danger small mt-1"></div>
                                    </div>

                                    <div class="form-group mb-0">
                                        <label class="form-label" for="phone">Phone Number<span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <select class="form-select" id="country_code" name="country_code"
                                                style="max-width: 155px; background-color: #f8f9fa;">
                                                @foreach ($dialCodes as $dial)
                                                    <option value="{{ $dial['code'] }}"
                                                        @selected(($prefillPhoneCode ?? '+91') === $dial['code'] && ($dial['name'] === 'India' || $prefillPhoneCode !== '+91' || $loop->first))>
                                                        {{ $dial['label'] }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <input type="tel" id="phone" name="phone" class="form-control"
                                                placeholder="Enter phone number"
                                                value="{{ old('phone', $prefillPhoneLocal) }}"
                                                required pattern="[0-9]{7,15}">
                                        </div>
                                        <small class="form-text text-muted">For SMS OTP verification (7–15 digits)</small>
                                        <div class="error-message text-danger small mt-1"></div>
                                    </div>

                                    <div class="form-group mb-0">
                                        <label class="form-label" for="password">
                                            Password
                                            @if(!$pendingCompany)<span class="text-danger">*</span>@endif
                                        </label>
                                        <input type="password" id="password" name="password" class="form-control"
                                            placeholder="{{ $pendingCompany ? 'Leave blank to keep existing password' : 'Minimum 8 characters' }}"
                                            @if(!$pendingCompany) required @endif>
                                        @if($pendingCompany)
                                            <small class="form-text text-muted">Leave blank to keep your existing password, or enter at least 8 characters to change it.</small>
                                        @endif
                                        <div class="error-message text-danger small mt-1"></div>
                                    </div>

                                    <div class="form-group mb-0">
                                        <label class="form-label" for="password_confirmation">
                                            Confirm Password
                                            @if(!$pendingCompany)<span class="text-danger">*</span>@endif
                                        </label>
                                        <input type="password" id="password_confirmation" name="password_confirmation"
                                            class="form-control"
                                            placeholder="{{ $pendingCompany ? 'Re-enter only if changing password' : 'Re-enter your password' }}"
                                            @if(!$pendingCompany) required @endif>
                                        <div class="error-message text-danger small mt-1"></div>
                                    </div>

                                    <div class="form-group mb-0">
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" id="terms_accepted"
                                                name="terms_accepted" value="1"
                                                @checked($pendingCompany?->terms_accepted_at !== null) required>
                                            <label class="form-check-label" for="terms_accepted">
                                                I agree to the Terms &amp; Conditions <span class="text-danger">*</span>
                                            </label>
                                        </div>
                                        <div class="error-message text-danger small mt-1"></div>
                                    </div>

                                    <div class="form-group mb-0 mt-3">
                                        <button type="button" id="step1ContinueBtn" class="btn btn-primary w-100" onclick="nextStep(2)">
                                            Continue to Account Details <i class="bi bi-arrow-right ms-2"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Step 2: Account Details -->
                            <div class="form-step {{ $initialStep === 2 ? 'active' : '' }}" id="step2">
                                <h5 class="mb-4">Account Details</h5>
                                <div class="form-float d-flex flex-column gap-3">

                                    <div class="form-group mb-0">
                                        <label class="form-label" for="company_type">Account Type<span class="text-danger">*</span></label>
                                        <select id="company_type" name="company_type" class="form-control form-select" required>
                                            <option value="">Select Account Type</option>
                                            @foreach ($accountTypes as $typeKey => $typeMeta)
                                                <option value="{{ $typeKey }}"
                                                    @selected(old('company_type', $pendingCompany?->company_type ?? 'company') === $typeKey)>
                                                    {{ $typeMeta['label'] }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <div class="error-message text-danger small mt-1"></div>
                                    </div>

                                    <div class="form-group mb-0">
                                        <label class="form-label" for="company_name">
                                            <span id="entityNameLabel">Company Name</span><span class="text-danger">*</span>
                                        </label>
                                        <input type="text" id="company_name" name="company_name" class="form-control"
                                            placeholder="Enter your company name"
                                            value="{{ old('name', $pendingCompany?->name) }}" required>
                                        <div class="error-message text-danger small mt-1"></div>
                                    </div>

                                    <div class="form-group mb-0">
                                        <label class="form-label" for="industry_id">Industry<span class="text-danger">*</span></label>
                                        <x-searchable-select
                                            id="industry_id"
                                            name="industry_id"
                                            :options="$industries ?? []"
                                            :value="old('industry_id', $prefillIndustryId)"
                                            empty-label="Select Industry"
                                            placeholder="Search & select industry..."
                                            search-placeholder="Type industry name and press Enter..."
                                            :required="true"
                                        />
                                        <div class="error-message text-danger small mt-1"></div>
                                    </div>

                                    <div class="form-group mb-0" id="companySizeGroup">
                                        <label class="form-label" for="company_size">
                                            <span id="entitySizeLabel">Company Size</span><span class="text-danger">*</span>
                                        </label>
                                        <select id="company_size" name="company_size" class="form-control form-select" required>
                                            <option value="">Select size</option>
                                            <option value="solo" @selected(old('company_size', $pendingCompany?->company_size) === 'solo')>Solo / Individual (1)</option>
                                            <option value="1-10" @selected(old('company_size', $pendingCompany?->company_size) === '1-10')>1-10 employees</option>
                                            <option value="11-50" @selected(old('company_size', $pendingCompany?->company_size) === '11-50')>11-50 employees</option>
                                            <option value="51-200" @selected(old('company_size', $pendingCompany?->company_size) === '51-200')>51-200 employees</option>
                                            <option value="201-500" @selected(old('company_size', $pendingCompany?->company_size) === '201-500')>201-500 employees</option>
                                            <option value="501+" @selected(old('company_size', $pendingCompany?->company_size) === '501+')>501+ employees</option>
                                        </select>
                                        <div class="error-message text-danger small mt-1"></div>
                                    </div>

                                    <div class="row g-3">
                                        <div class="col-md-6 form-group mb-0">
                                            <label class="form-label" for="country">Country<span class="text-danger">*</span></label>
                                            <x-searchable-select
                                                id="country"
                                                name="country"
                                                :options="$countries"
                                                :value="old('country', $prefillLocation['country_id'] ?? null)"
                                                empty-label="Select Country"
                                                placeholder="Search & select country..."
                                                search-placeholder="Type country name..."
                                                :required="true"
                                            />
                                            <div class="error-message text-danger small mt-1"></div>
                                        </div>
                                        <div class="col-md-6 form-group mb-0">
                                            <label class="form-label" for="state">State<span class="text-danger">*</span></label>
                                            <x-searchable-select
                                                id="state"
                                                name="state"
                                                empty-label="Select State"
                                                placeholder="Select State"
                                                search-placeholder="Type state name..."
                                                :required="true"
                                                :disabled="empty($prefillLocation['country_id'])"
                                            >
                                                <option value="">Select State</option>
                                            </x-searchable-select>
                                            <div class="error-message text-danger small mt-1"></div>
                                        </div>
                                    </div>

                                    <div class="row g-3">
                                        <div class="col-md-6 form-group mb-0">
                                            <label class="form-label" for="district">District<span class="text-danger">*</span></label>
                                            <x-searchable-select
                                                id="district"
                                                name="district"
                                                empty-label="Select District"
                                                placeholder="Select District"
                                                search-placeholder="Type district name..."
                                                :required="true"
                                                :disabled="empty($prefillLocation['state_id'])"
                                            >
                                                <option value="">Select District</option>
                                            </x-searchable-select>
                                            <div class="error-message text-danger small mt-1"></div>
                                        </div>
                                        <div class="col-md-6 form-group mb-0">
                                            <label class="form-label" for="city">City<span class="text-danger">*</span></label>
                                            <x-searchable-select
                                                id="city"
                                                name="city"
                                                empty-label="Select City"
                                                placeholder="Select City"
                                                search-placeholder="Type city name..."
                                                :required="true"
                                                :disabled="empty($prefillLocation['district_id'])"
                                            >
                                                <option value="">Select City</option>
                                            </x-searchable-select>
                                            <div class="error-message text-danger small mt-1"></div>
                                        </div>
                                    </div>

                                    <div class="form-group mb-0">
                                        <label class="form-label" for="website">Website <span class="text-muted fw-normal">(Optional)</span></label>
                                        <input type="url" id="website" name="website" class="form-control"
                                            placeholder="https://yourcompany.com"
                                            value="{{ old('website', $pendingCompany?->website) }}">
                                        <div class="error-message text-danger small mt-1"></div>
                                    </div>

                                    <div class="form-group mb-0">
                                        <label class="form-label d-flex justify-content-between align-items-center" for="about_us">
                                            <span><span id="aboutLabel">About Company</span><span class="text-danger">*</span></span>
                                            <small id="aboutUsCounter" class="text-muted fw-normal">0 / 1000</small>
                                        </label>
                                        <textarea id="about_us" name="about_us" class="form-control" rows="4"
                                            maxlength="1000"
                                            placeholder="Brief description of your company (max 1000 characters)" required>{{ old('about_us', $pendingCompany?->about_us) }}</textarea>
                                        <div class="error-message text-danger small mt-1"></div>
                                    </div>

                                    <div class="form-group mb-0 mt-3 d-flex gap-2">
                                        <button type="button" id="step2BackBtn" class="btn btn-outline-secondary" onclick="prevStep(1)">
                                            <i class="bi bi-arrow-left me-2"></i> Back
                                        </button>
                                        <button type="button" id="step2SubmitBtn" class="btn btn-primary flex-fill" onclick="nextStep(3)">
                                            Continue to Verification <i class="bi bi-arrow-right ms-2"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                        </form>

                        <div class="text-center mt-3">
                            <p class="mb-0">Already have an account? <a href="{{ route('company.login') }}"
                                    class="text-primary fw-medium">Sign In</a></p>
                        </div>

                    </div>
                </div>

            </div>
            <!-- /row -->
        </div>
    </section>
    <!-- Registration Form End -->

@endsection

@push('styles')
    <style>
        .form-step { display: none; }
        .form-step.active { display: block; }
        .steps-progress { position: relative; padding: 16px 0; }
        .steps-progress::before {
            content: ''; position: absolute; top: 50%; left: 12%; right: 12%;
            height: 2px; background: #e2e8f0; z-index: 0;
        }
        .step-item { text-align: center; position: relative; z-index: 1; flex: 1; cursor: pointer; }
        .step-circle {
            width: 38px; height: 38px; border-radius: 50%; background: #fff;
            border: 2px solid #cbd5e1; display: flex; align-items: center;
            justify-content: center; margin: 0 auto 6px; font-weight: 700; color: #64748b;
        }
        .step-item.active .step-circle { background: var(--saas-blue); border-color: var(--saas-blue); color: #fff; }
        .step-item.completed .step-circle { background: #10b981; border-color: #10b981; color: #fff; }
        .step-label { font-size: 13px; color: #64748b; }
        .step-item.active .step-label { color: var(--saas-blue); font-weight: 600; }
    </style>
@endpush

@push('scripts')
    <script>
        window.initialStep = {{ $initialStep ?? 1 }};
        window.userId = {{ $companyId ?? 'null' }};
        window.accountTypeMeta = @json($accountTypes);
        window.prefillLocation = @json($prefillLocation);
        window.locationRoutes = {
            states: "{{ route('company.get-states', ':id') }}",
            districts: "{{ route('company.get-districts', ':id') }}",
            cities: "{{ route('company.get-cities', ':id') }}",
        };
    </script>
    <script src="{{ asset('company-assets/register.js') }}?v={{ filemtime(public_path('company-assets/register.js')) }}"></script>
@endpush
