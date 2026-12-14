@extends('layouts.frontend')

@section('title', 'Verify OTP - ' . config('app.name'))
@section('meta_description', 'Verify your account with OTP')
@section('body-class', 'otp-verification-page')

@section('content')

    @include('includes.page-banner', [
        'title' => 'Verify Your Account',
        'subtitle' => 'Confirm your email and phone verification codes to activate onboarding.',
        'breadcrumbs' => [
            ['label' => 'Home', 'url' => route('home')],
            ['label' => 'Registration', 'url' => route('company.register')],
            ['label' => 'Verify OTP'],
        ],
    ])

    <!-- OTP Verification Section -->
    <section class="saas-inner-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-xl-6 col-lg-7 col-md-9">
                    <div class="saas-auth-card" data-aos="fade-up" data-aos-delay="100">

                        <!-- Header -->
                        <div class="form-heads text-center mb-4">
                            <div class="saas-auth-icon mb-3">
                                <i class="bi bi-shield-check"></i>
                            </div>
                            <h2 class="h4 fw-bold mb-1">Enter Verification Code</h2>
                            <p class="text-muted small mb-0">We've sent verification codes to <strong id="identifierDisplay">{{ collect([$email ?? null, $phone ?? null])->filter()->implode(' & ') }}</strong></p>
                        </div>

                        <!-- Alert Messages -->
                        <div id="alertMessage" class="alert alert-dismissible fade" style="display: none;" role="alert">
                            <span id="alertText"></span>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>

                        <!-- OTP Form -->
                        <form id="otpForm" class="otp-form">
                            <!-- Email OTP -->
                            <div class="form-group mb-4">
                                <label class="form-label d-flex justify-content-between">
                                    <span>Email OTP <small class="text-muted">({{ $email }})</small></span>
                                    <button type="button" class="btn btn-link btn-sm p-0" id="resendEmailBtn" disabled>
                                        Resend (<span id="emailCountdown">60</span>s)
                                    </button>
                                </label>
                                <input type="text" id="email_otp" name="email_otp"
                                    class="form-control form-control-lg text-center" placeholder="Enter Email OTP"
                                    maxlength="6" pattern="[0-9]{6}" required autocomplete="off" inputmode="numeric">
                                <div class="error-message text-danger small mt-1"></div>
                                @if (app()->environment(['local', 'testing']))
                                    <small class="text-muted d-block mt-1">Dev Mode OTP: <strong>123456</strong> (or check logs/email)</small>
                                @endif
                            </div>

                            <!-- Phone OTP -->
                            <div class="form-group mb-4">
                                <label class="form-label d-flex justify-content-between">
                                    <span>Phone OTP <small class="text-muted">({{ $phone }})</small></span>
                                    <button type="button" class="btn btn-link btn-sm p-0" id="resendPhoneBtn" disabled>
                                        Resend (<span id="phoneCountdown">60</span>s)
                                    </button>
                                </label>
                                <input type="text" id="phone_otp" name="phone_otp"
                                    class="form-control form-control-lg text-center" placeholder="Enter Phone OTP"
                                    maxlength="6" pattern="[0-9]{4,6}" required autocomplete="off" inputmode="numeric">
                                <div class="error-message text-danger small mt-1"></div>
                                @if (app()->environment(['local', 'testing']))
                                    <small class="text-muted d-block mt-1">Dev Mode OTP: <strong>1234</strong></small>
                                @endif
                            </div>

                            <div class="form-group mb-3">
                                <button type="submit" id="verifyBtn" class="btn btn-primary w-100 btn-lg">
                                    <i class="bi bi-check-circle me-2"></i> Verify Both OTPs
                                </button>
                            </div>
                        </form>

                        <div class="text-center mt-4">
                            <p class="mb-0">
                                <a href="{{ route('company.register') }}" class="text-muted">
                                    <i class="bi bi-arrow-left me-1"></i> Back to Registration
                                </a>
                            </p>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- End OTP Verification Section -->

@endsection

@push('styles')
    <style>
        #email_otp,
        #phone_otp {
            font-size: 22px;
            letter-spacing: 8px;
            font-weight: 700;
            padding: 12px;
        }
    </style>
@endpush

@push('scripts')
    <script>
        window.userEmail = "{{ $email }}";
        window.userPhone = "{{ $phone }}";
        window.emailVerified = {{ $emailVerified ? 'true' : 'false' }};
        window.phoneVerified = {{ $phoneVerified ? 'true' : 'false' }};
        window.verificationNeeded = @json($verificationNeeded);
    </script>
    <script src="{{ asset('company-assets/verify-otp.js') }}?v={{ time() }}"></script>
@endpush
