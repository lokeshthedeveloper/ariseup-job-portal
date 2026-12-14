@extends('layouts.frontend')

@section('title', 'Contact Us - ' . config('app.name'))
@section('meta_description', 'Get in touch with us. We are here to help with enterprise plans, onboarding, and support.')
@section('body-class', 'contact-page')

@section('content')

    @include('includes.page-banner', [
        'title' => 'Contact Us',
        'subtitle' => 'Have questions about launching your white-label job portal or enterprise plans? Our team is ready to help.',
        'breadcrumbs' => [
            ['label' => 'Home', 'url' => route('home')],
            ['label' => 'Contact'],
        ],
    ])

    <section id="contact" class="saas-inner-section">
        <div class="container">
            <div class="row g-4">

                <!-- Contact Info -->
                <div class="col-lg-4">
                    <div class="d-flex flex-column gap-3">
                        <div class="saas-surface-card p-4 d-flex align-items-start gap-3">
                            <span class="saas-icon-box flex-shrink-0" style="width: 46px; height: 46px; font-size: 20px;">
                                <i class="bi bi-geo-alt"></i>
                            </span>
                            <div>
                                <h3 class="h6 fw-bold mb-1">Location</h3>
                                <p class="small text-muted mb-0">
                                    {{ config('app.address_line1', 'Remote-First SaaS Platform') }}@if(config('app.address_line2')), {{ config('app.address_line2') }}@endif
                                </p>
                            </div>
                        </div>

                        <div class="saas-surface-card p-4 d-flex align-items-start gap-3">
                            <span class="saas-icon-box flex-shrink-0" style="width: 46px; height: 46px; font-size: 20px;">
                                <i class="bi bi-telephone"></i>
                            </span>
                            <div>
                                <h3 class="h6 fw-bold mb-1">Call Us</h3>
                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', (string) config('app.contact_phone', '+91 98765 43210')) }}" class="small text-muted text-decoration-none">
                                    {{ config('app.contact_phone', '+91 98765 43210') }}
                                </a>
                            </div>
                        </div>

                        <div class="saas-surface-card p-4 d-flex align-items-start gap-3">
                            <span class="saas-icon-box flex-shrink-0" style="width: 46px; height: 46px; font-size: 20px;">
                                <i class="bi bi-envelope"></i>
                            </span>
                            <div>
                                <h3 class="h6 fw-bold mb-1">Email Us</h3>
                                <a href="mailto:{{ config('app.contact_email', 'support@ariseup.in') }}" class="small text-muted text-decoration-none">
                                    {{ config('app.contact_email', 'support@ariseup.in') }}
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Contact Form -->
                <div class="col-lg-8">
                    <div class="saas-surface-card p-4 p-md-5">
                        <h2 class="h4 fw-bold mb-1">Send Us a Message</h2>
                        <p class="small text-muted mb-4">We typically respond within one business day.</p>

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

                        <form action="{{ route('contact.submit') }}" method="POST">
                            @csrf
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="contact_name" class="form-label small fw-semibold">Your Name <span class="text-danger">*</span></label>
                                    <input type="text" id="contact_name" name="name"
                                           class="form-control @error('name') is-invalid @enderror"
                                           placeholder="Your full name" value="{{ old('name') }}" required>
                                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="contact_email" class="form-label small fw-semibold">Your Email <span class="text-danger">*</span></label>
                                    <input type="email" id="contact_email" name="email"
                                           class="form-control @error('email') is-invalid @enderror"
                                           placeholder="you@company.com" value="{{ old('email') }}" required>
                                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-12">
                                    <label for="contact_subject" class="form-label small fw-semibold">Subject <span class="text-danger">*</span></label>
                                    <input type="text" id="contact_subject" name="subject"
                                           class="form-control @error('subject') is-invalid @enderror"
                                           placeholder="How can we help?" value="{{ old('subject') }}" required>
                                    @error('subject')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-12">
                                    <label for="contact_message" class="form-label small fw-semibold">Message <span class="text-danger">*</span></label>
                                    <textarea id="contact_message" name="message" rows="5"
                                              class="form-control @error('message') is-invalid @enderror"
                                              placeholder="Tell us about your team or requirements..." required>{{ old('message') }}</textarea>
                                    @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-12 pt-2">
                                    <button type="submit" class="btn btn-primary rounded-pill px-4 py-2 fw-semibold">
                                        <i class="bi bi-send me-2"></i>Send Message
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </section>

@endsection
