@extends('layouts.frontend')

@section('title', 'Reset Password - ' . config('app.name'))
@section('body-class', 'company-reset-password-page')

@section('content')

    @include('includes.page-banner', [
        'title' => 'Reset Password',
        'subtitle' => 'Set a new password for your company administrator account.',
        'breadcrumbs' => [
            ['label' => 'Home', 'url' => route('home')],
            ['label' => 'Reset Password'],
        ],
    ])

    <section class="saas-inner-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-6 col-lg-5">
                    <div class="saas-auth-card">
                        <div class="text-center mb-4">
                            <span class="saas-auth-icon mb-3"><i class="bi bi-shield-lock"></i></span>
                            <h2 class="h4 fw-bold mb-1">Set New Password</h2>
                            <p class="small text-muted mb-0">Choose a strong password of at least 8 characters.</p>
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

                        <form action="{{ route('company.reset-password.submit') }}" method="POST">
                            @csrf
                            <input type="hidden" name="token" value="{{ $token }}">
                            <div class="mb-3">
                                <label for="email" class="form-label small fw-semibold">Email Address</label>
                                <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email', request('email')) }}" required readonly>
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label small fw-semibold">New Password</label>
                                <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" required autocomplete="new-password">
                                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-4">
                                <label for="password_confirmation" class="form-label small fw-semibold">Confirm Password</label>
                                <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary rounded-pill py-2 fw-semibold">Reset Password</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

@endsection
