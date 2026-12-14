@extends('layouts.frontend')

@section('title', 'Company Registration - ' . config('app.name'))
@section('meta_description', 'Register your company and start hiring top talent today')
@section('body-class', 'company-registration-page')

@section('content')

    @include('includes.page-banner', [
        'title' => 'Register Your Company',
        'subtitle' => 'Launch your white-label recruitment portal in minutes with automated domain & team setup.',
        'breadcrumbs' => [
            ['label' => 'Home', 'url' => route('home')],
            ['label' => 'Company Registration'],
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
                            <h3>{{ $initialStep > 1 ? 'Complete Your Profile' : 'Create Your Company Profile' }}</h3>
                            <p class="text-muted">
                                {{ $initialStep > 1 ? 'Please complete the remaining steps' : 'Start hiring the best talent today' }}
                            </p>
                        </div>

                        <!-- Progress Steps -->
                        <div class="steps-progress mb-4">
                            <div class="d-flex justify-content-between">
                                <div class="step-item active" data-step="1">
                                    <div class="step-circle">1</div>
                                    <span class="step-label">Account</span>
                                </div>
                                <div class="step-item" data-step="2">
                                    <div class="step-circle">2</div>
                                    <span class="step-label">Company</span>
                                </div>
                            </div>
                        </div>

                        <!-- Alert Messages -->
                        <div id="alertMessage" class="alert alert-dismissible fade" style="display: none;" role="alert">
                            <span id="alertText"></span>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>

                        <!-- Registration Form -->
                        <form id="registrationForm" class="registration-form">

                            <!-- Step 1: Account Information -->
                            <div class="form-step active" id="step1">
                                <h5 class="mb-4">Account Information</h5>
                                <div class="form-float d-flex flex-column gap-3">

                                    <div class="form-group mb-0">
                                        <label class="form-label">Full Name<span class="text-danger">*</span></label>
                                        <input type="text" id="contact_name" name="contact_name" class="form-control"
                                            placeholder="Enter your full name" required>
                                        <div class="error-message text-danger small mt-1"></div>
                                    </div>

                                    <div class="form-group mb-0">
                                        <label class="form-label">Email Address<span class="text-danger">*</span></label>
                                        <input type="email" id="email" name="email" class="form-control"
                                            placeholder="your.email@company.com" required>
                                        <small class="form-text text-muted">We'll send OTP to this email for
                                            verification</small>
                                        <div class="error-message text-danger small mt-1"></div>
                                    </div>

                                    <div class="form-group mb-0">
                                        <label class="form-label">Phone Number<span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <select class="form-select" id="country_code" name="country_code"
                                                style="max-width: 100px; background-color: #f8f9fa;">
                                                <option value="+91">🇮🇳 +91</option>
                                                <option value="+1">🇺🇸 +1</option>
                                                <option value="+44">🇬🇧 +44</option>
                                                <option value="+61">🇦🇺 +61</option>
                                                <option value="+81">🇯🇵 +81</option>
                                                <option value="+49">🇩🇪 +49</option>
                                                <option value="+33">🇫🇷 +33</option>
                                                <option value="+86">🇨🇳 +86</option>
                                            </select>
                                            <input type="tel" id="phone" name="phone" class="form-control"
                                                placeholder="0000000000" required pattern="[0-9]{10}">
                                        </div>
                                        <small class="form-text text-muted">For SMS OTP verification</small>
                                        <div class="error-message text-danger small mt-1"></div>
                                    </div>

                                    <div class="form-group mb-0">
                                        <label class="form-label">Password<span class="text-danger">*</span></label>
                                        <input type="password" id="password" name="password" class="form-control"
                                            placeholder="Minimum 8 characters" required>
                                        <div class="error-message text-danger small mt-1"></div>
                                    </div>

                                    <div class="form-group mb-0">
                                        <label class="form-label">Confirm Password<span class="text-danger">*</span></label>
                                        <input type="password" id="password_confirmation" name="password_confirmation"
                                            class="form-control" placeholder="Re-enter your password" required>
                                        <div class="error-message text-danger small mt-1"></div>
                                    </div>

                                    <div class="form-group mb-0">
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" id="terms_accepted"
                                                name="terms_accepted" value="1" required>
                                            <label class="form-check-label" for="terms_accepted">
                                                I agree to the Terms &amp; Conditions <span class="text-danger">*</span>
                                            </label>
                                        </div>
                                        <div class="error-message text-danger small mt-1"></div>
                                    </div>

                                    <div class="form-group mb-0 mt-3">
                                        <button type="button" class="btn btn-primary w-100" onclick="nextStep(2)">
                                            Continue to Company Details <i class="bi bi-arrow-right ms-2"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Step 2: Company Details -->
                            <div class="form-step" id="step2">
                                <h5 class="mb-4">Company Details</h5>
                                <div class="form-float d-flex flex-column gap-3">

                                    <div class="form-group mb-0">
                                        <label class="form-label">Company Name<span class="text-danger">*</span></label>
                                        <input type="text" id="company_name" name="company_name" class="form-control"
                                            placeholder="Your company name" required>
                                        <div class="error-message text-danger small mt-1"></div>
                                    </div>

                                    <div class="form-group mb-0">
                                        <label class="form-label">Company Type<span class="text-danger">*</span></label>
                                        <select id="company_type" name="company_type" class="form-control form-select"
                                            required>
                                            <option value="">Select company type</option>
                                            <option value="company">Company</option>
                                            <option value="consultancy">Consultancy</option>
                                        </select>
                                        <div class="error-message text-danger small mt-1"></div>
                                    </div>

                                    <div class="form-group mb-0">
                                        <label class="form-label">Industry<span class="text-danger">*</span></label>
                                        <select id="industry_id" name="industry_id" class="form-control form-select" required>
                                            <option value="">Select Industry</option>
                                            @foreach ($industries ?? [] as $industry)
                                                <option value="{{ $industry->id }}">{{ $industry->name }}</option>
                                            @endforeach
                                        </select>
                                        <div class="error-message text-danger small mt-1"></div>
                                    </div>

                                    <div class="form-group mb-0">
                                        <label class="form-label">Company Size<span class="text-danger">*</span></label>
                                        <select id="company_size" name="company_size" class="form-control form-select"
                                            required>
                                            <option value="">Select size</option>
                                            <option value="1-10">1-10 employees</option>
                                            <option value="11-50">11-50 employees</option>
                                            <option value="51-200">51-200 employees</option>
                                            <option value="201-500">201-500 employees</option>
                                            <option value="501+">501+ employees</option>
                                        </select>
                                        <div class="error-message text-danger small mt-1"></div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6 form-group mb-0">
                                            <label class="form-label">Country<span class="text-danger">*</span></label>
                                            <select id="country" name="country" class="form-control form-select"
                                                required>
                                                <option value="">Select Country</option>
                                                @foreach ($countries as $country)
                                                    <option value="{{ $country->id }}">{{ $country->name }}</option>
                                                @endforeach
                                            </select>
                                            <div class="error-message text-danger small mt-1"></div>
                                        </div>
                                        <div class="col-md-6 form-group mb-0">
                                            <label class="form-label">State<span class="text-danger">*</span></label>
                                            <select id="state" name="state" class="form-control form-select"
                                                required>
                                                <option value="">Select State</option>
                                            </select>
                                            <div class="error-message text-danger small mt-1"></div>
                                        </div>
                                    </div>

                                    <div class="row mt-3">
                                        <div class="col-md-6 form-group mb-0">
                                            <label class="form-label">District<span class="text-danger">*</span></label>
                                            <select id="district" name="district" class="form-control form-select"
                                                required>
                                                <option value="">Select District</option>
                                            </select>
                                            <div class="error-message text-danger small mt-1"></div>
                                        </div>
                                        <div class="col-md-6 form-group mb-0">
                                            <label class="form-label">City<span class="text-danger">*</span></label>
                                            <select id="city" name="city" class="form-control form-select"
                                                required>
                                                <option value="">Select City</option>
                                            </select>
                                            <div class="error-message text-danger small mt-1"></div>
                                        </div>
                                    </div>

                                    <div class="form-group mb-0">
                                        <label class="form-label">Website<span class="text-danger">*</span></label>
                                        <input type="url" id="website" name="website" class="form-control"
                                            placeholder="https://yourcompany.com" required>
                                        <div class="error-message text-danger small mt-1"></div>
                                    </div>

                                    <div class="form-group mb-0">
                                        <label class="form-label">About Company<span class="text-danger">*</span></label>
                                        <textarea id="about_us" name="about_us" class="form-control" rows="4"
                                            placeholder="Brief description of your company" required></textarea>
                                        <div class="error-message text-danger small mt-1"></div>
                                    </div>

                                    <div class="form-group mb-0 mt-3 d-flex gap-2">
                                        <button type="button" class="btn btn-secondary" onclick="prevStep(1)">
                                            <i class="bi bi-arrow-left me-2"></i> Back
                                        </button>
                                        <button type="button" class="btn btn-primary flex-fill" onclick="nextStep(3)">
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
        .step-item { text-align: center; position: relative; z-index: 1; flex: 1; }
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
    </script>
    <script src="{{ asset('company-assets/register.js') }}?v={{ filemtime(public_path('company-assets/register.js')) }}"></script>
    <script>
        $(document).ready(function() {
            // Country Change
            $('#country').change(function() {
                var countryId = $(this).val();
                if (countryId) {
                    $.ajax({
                        url: "{{ route('company.get-states', ':id') }}".replace(':id', countryId),
                        type: "GET",
                        dataType: "json",
                        success: function(data) {
                            $('#state').empty().append(
                                '<option value="">Select State</option>');
                            $.each(data, function(key, value) {
                                $('#state').append('<option value="' + value.id + '">' +
                                    value.name + '</option>');
                            });
                            $('#state').prop('disabled', false);
                            $('#district').empty().append(
                                '<option value="">Select District</option>').prop(
                                'disabled', true);
                            $('#city').empty().append('<option value="">Select City</option>')
                                .prop('disabled', true);
                        }
                    });
                } else {
                    $('#state').empty().append('<option value="">Select State</option>').prop('disabled',
                        true);
                    $('#district').empty().append('<option value="">Select District</option>').prop(
                        'disabled', true);
                    $('#city').empty().append('<option value="">Select City</option>').prop('disabled',
                        true);
                }
            });

            // State Change
            $('#state').change(function() {
                var stateId = $(this).val();
                if (stateId) {
                    $.ajax({
                        url: "{{ route('company.get-districts', ':id') }}".replace(':id', stateId),
                        type: "GET",
                        dataType: "json",
                        success: function(data) {
                            $('#district').empty().append(
                                '<option value="">Select District</option>');
                            $.each(data, function(key, value) {
                                $('#district').append('<option value="' + value.id +
                                    '">' + value.name + '</option>');
                            });
                            $('#district').prop('disabled', false);
                            $('#city').empty().append('<option value="">Select City</option>')
                                .prop('disabled', true);
                        }
                    });
                } else {
                    $('#district').empty().append('<option value="">Select District</option>').prop(
                        'disabled', true);
                    $('#city').empty().append('<option value="">Select City</option>').prop('disabled',
                        true);
                }
            });

            // District Change
            $('#district').change(function() {
                var districtId = $(this).val();
                if (districtId) {
                    $.ajax({
                        url: "{{ route('company.get-cities', ':id') }}".replace(':id', districtId),
                        type: "GET",
                        dataType: "json",
                        success: function(data) {
                            $('#city').empty().append('<option value="">Select City</option>');
                            $.each(data, function(key, value) {
                                $('#city').append('<option value="' + value.id + '">' +
                                    value.name + '</option>');
                            });
                            $('#city').prop('disabled', false);
                        }
                    });
                } else {
                    $('#city').empty().append('<option value="">Select City</option>').prop('disabled',
                        true);
                }
            });
        });
    </script>
@endpush
