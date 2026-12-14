@extends('layouts.frontend')

@section('title', 'Forgot Password - ' . config('app.name'))
@section('body-class', 'company-forgot-password-page')

@section('content')

    @include('includes.page-banner', [
        'title' => 'Forgot Password',
        'subtitle' => 'Recover access to your company administration portal.',
        'breadcrumbs' => [
            ['label' => 'Home', 'url' => route('home')],
            ['label' => 'Company Login', 'url' => route('company.login')],
            ['label' => 'Forgot Password'],
        ],
    ])

    <section class="saas-inner-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-6 col-lg-5">
                    <div class="saas-auth-card">
                        <div class="text-center mb-4">
                            <span class="saas-auth-icon mb-3"><i class="bi bi-key"></i></span>
                            <h2 class="h4 fw-bold mb-1">Reset Password</h2>
                            <p class="small text-muted mb-0">Enter your email address and we'll send you a reset link.</p>
                        </div>

                        @if (session('status'))
                            <div class="alert alert-success small">{{ session('status') }}</div>
                        @endif

                        @if (session('error'))
                            <div class="alert alert-danger small">{{ session('error') }}</div>
                        @endif

                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul class="mb-0 small">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form action="{{ route('company.forgot-password.submit') }}" method="POST">
                            @csrf
                            <div class="mb-4">
                                <label for="email" class="form-label small fw-semibold">Email Address</label>
                                <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" required autocomplete="email">
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary rounded-pill py-2 fw-semibold">Send Reset Link</button>
                            </div>
                        </form>

                        <div class="text-center mt-4 pt-3 border-top small">
                            <a href="{{ route('company.login') }}" class="text-primary text-decoration-none fw-semibold">
                                <i class="bi bi-arrow-left me-1"></i>Back to Login
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

@endsection
