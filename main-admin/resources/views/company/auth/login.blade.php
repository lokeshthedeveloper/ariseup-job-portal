@extends('layouts.frontend')

@section('title', 'Company Login - ' . config('app.name'))
@section('body-class', 'company-login-page')

@section('content')

    @include('includes.page-banner', [
        'title' => 'Company Login',
        'subtitle' => 'Sign in to manage your white-label portal, jobs, candidates, and billing.',
        'breadcrumbs' => [
            ['label' => 'Home', 'url' => route('home')],
            ['label' => 'Company Login'],
        ],
    ])

    <section class="saas-inner-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-6 col-lg-5">
                    <div class="saas-auth-card">
                        <div class="text-center mb-4">
                            <span class="saas-auth-icon mb-3"><i class="bi bi-building-lock"></i></span>
                            <h2 class="h4 fw-bold mb-1">Sign In to Your Portal</h2>
                            <p class="small text-muted mb-0">Enter your company administrator credentials</p>
                        </div>

                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul class="mb-0 small">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if (session('status'))
                            <div class="alert alert-success small">{{ session('status') }}</div>
                        @endif

                        @if (session('error'))
                            <div class="alert alert-danger small">{{ session('error') }}</div>
                        @endif

                        <form action="{{ route('company.login.submit') }}" method="POST">
                            @csrf
                            <div class="mb-3">
                                <label for="email" class="form-label small fw-semibold">Email Address</label>
                                <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" required autocomplete="email">
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label small fw-semibold">Password</label>
                                <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" required autocomplete="current-password">
                                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-4 d-flex justify-content-between align-items-center small">
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" id="remember" name="remember" @checked(old('remember'))>
                                    <label class="form-check-label" for="remember">Remember me</label>
                                </div>
                                <a href="{{ route('company.forgot-password') }}" class="text-primary text-decoration-none fw-semibold">Forgot Password?</a>
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary rounded-pill py-2 fw-semibold">Login</button>
                            </div>
                        </form>

                        <div class="text-center mt-4 pt-3 border-top small">
                            Don't have a company account?
                            <a href="{{ route('company.register') }}" class="text-primary fw-semibold text-decoration-none">Register here</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

@endsection
