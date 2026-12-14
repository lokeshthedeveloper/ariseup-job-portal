<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Ariseup') }} — White-Label Multi-Tenant Job Portal SaaS</title>
    <meta name="description" content="Launch your fully branded recruitment platform in minutes with custom domains, resume builder, ATS pipeline, and referral network.">

    <link href="{{ asset('frontend-assets/img/favicon.png') }}" rel="icon">
    <link href="{{ asset('frontend-assets/img/apple-touch-icon.png') }}" rel="apple-touch-icon">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link href="{{ asset('frontend-assets/vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('frontend-assets/vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="stylesheet">
    <link href="{{ asset('frontend-assets/css/homepage.css') }}" rel="stylesheet">
</head>

<body id="top" class="lp-body">

    <!-- 1. Compact Top Contact Bar -->
    <div class="lp-topbar">
        <div class="lp-container d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex flex-wrap align-items-center gap-3 gap-md-4">
                <a href="mailto:{{ config('app.contact_email', 'support@ariseup.in') }}" class="d-inline-flex align-items-center gap-1">
                    <i class="bi bi-envelope"></i>
                    <span>{{ config('app.contact_email', 'support@ariseup.in') }}</span>
                </a>
                <a href="tel:{{ preg_replace('/[^0-9+]/', '', (string) config('app.contact_phone', '+91 98765 43210')) }}" class="d-inline-flex align-items-center gap-1">
                    <i class="bi bi-telephone"></i>
                    <span>{{ config('app.contact_phone', '+91 98765 43210') }}</span>
                </a>
            </div>
            <div class="d-none d-md-block">Multi-Tenant White-Label Recruitment Platform</div>
        </div>
    </div>

    <!-- 2. Clean White Sticky Header -->
    <header class="lp-header">
        <nav class="navbar navbar-expand-lg lp-navbar p-0" aria-label="Primary navigation">
            <div class="lp-container w-100 d-flex flex-wrap align-items-center justify-content-between">
                <a href="{{ route('home') }}" class="lp-brand py-2">
                    <span class="lp-brand-mark"><i class="bi bi-briefcase-fill"></i></span>
                    <span>{{ config('app.name', 'Ariseup') }}</span>
                </a>

                <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse"
                        data-bs-target="#lpMainNav" aria-controls="lpMainNav" aria-expanded="false"
                        aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="lpMainNav">
                    <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1 py-3 py-lg-0">
                        <li class="nav-item">
                            <a class="nav-link lp-nav-link active" href="{{ route('home') }}">Home</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link lp-nav-link" href="#features">Features</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link lp-nav-link" href="#pricing">Pricing</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link lp-nav-link" href="{{ route('blog.index') }}">Blog</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link lp-nav-link" href="{{ route('contact') }}">Contact</a>
                        </li>

                        @if (Auth::guard('company')->check())
                            @php $navCompany = Auth::guard('company')->user(); @endphp
                            <li class="nav-item dropdown ms-lg-3 mt-2 mt-lg-0">
                                <button class="lp-btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="bi bi-person-circle"></i>
                                    <span>{{ $navCompany->name ?? $navCompany->contact_name }}</span>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow-sm border mt-2">
                                    <li>
                                        <a class="dropdown-item small" href="{{ route('company.dashboard') }}">
                                            <i class="bi bi-speedometer2 me-2 text-primary"></i>Dashboard
                                        </a>
                                    </li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <form action="{{ route('company.logout') }}" method="POST">
                                            @csrf
                                            <button type="submit" class="dropdown-item small text-danger">
                                                <i class="bi bi-box-arrow-right me-2"></i>Logout
                                            </button>
                                        </form>
                                    </li>
                                </ul>
                            </li>
                        @else
                            <li class="nav-item dropdown ms-lg-3 mt-2 mt-lg-0">
                                <button class="lp-btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <span>For Companies</span>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow-sm border mt-2">
                                    <li>
                                        <a class="dropdown-item small" href="{{ route('company.login') }}">
                                            <i class="bi bi-box-arrow-in-right me-2 text-primary"></i>Company Login
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item small" href="{{ route('company.register') }}">
                                            <i class="bi bi-person-plus me-2 text-primary"></i>Register Company
                                        </a>
                                    </li>
                                </ul>
                            </li>
                        @endif
                    </ul>
                </div>
            </div>
        </nav>
    </header>

    <main>
        <!-- 3. Modern Two-Column Hero -->
        <section class="lp-hero">
            <div class="lp-container">
                <div class="row align-items-center g-5">
                    <div class="col-lg-6 text-center text-lg-start">
                        <span class="lp-eyebrow">
                            <i class="bi bi-layers-fill"></i>
                            <span>White-Label Job Portal Infrastructure</span>
                        </span>

                        <h1 class="lp-hero-title">
                            Build Your <span>Dream Job Portal</span> In Minutes
                        </h1>

                        <p class="lp-hero-desc">
                            Launch your own branded recruitment platform without engineering overhead. Manage employers, candidates, structured ATS pipelines, and custom domains in one workspace.
                        </p>

                        <div class="d-flex flex-wrap gap-3 justify-content-center justify-content-lg-start">
                            <a href="{{ route('company.register') }}" class="lp-btn-primary lp-btn-lg">
                                Start Free Trial <i class="bi bi-arrow-right"></i>
                            </a>
                            <a href="#how-it-works" class="lp-btn-secondary lp-btn-lg">
                                See How It Works
                            </a>
                        </div>

                        <div class="lp-hero-stats justify-content-center justify-content-lg-start">
                            <div>
                                <div class="lp-hero-stat-num">{{ number_format($stats['portals'] ?? 0) }}</div>
                                <div class="lp-hero-stat-label">Active Portals</div>
                            </div>
                            <div>
                                <div class="lp-hero-stat-num">{{ number_format($stats['jobs'] ?? 0) }}</div>
                                <div class="lp-hero-stat-label">Jobs Published</div>
                            </div>
                            <div>
                                <div class="lp-hero-stat-num">{{ number_format($stats['candidates'] ?? 0) }}</div>
                                <div class="lp-hero-stat-label">Registered Candidates</div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="lp-hero-frame">
                            <img src="https://images.unsplash.com/photo-1551434678-e076c223a692?ixlib=rb-4.0.3&auto=format&fit=crop&w=1000&q=80"
                                 class="lp-hero-img"
                                 alt="Recruitment workspace and analytics">
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 4. How It Works (White Background) -->
        <section id="how-it-works" class="lp-section lp-section-white">
            <div class="lp-container">
                <div class="text-center mb-5">
                    <div class="lp-section-kicker">Workflow</div>
                    <h2 class="lp-section-title">How It Works</h2>
                    <p class="lp-section-sub mx-auto">Get your multi-tenant job portal configured and live in three simple steps.</p>
                </div>

                <div class="row g-4">
                    <div class="col-md-4">
                        <div class="lp-card">
                            <span class="lp-step-tag">Step 01</span>
                            <div class="lp-icon-wrap"><i class="bi bi-person-plus"></i></div>
                            <h3 class="lp-card-title">Sign Up</h3>
                            <p class="lp-card-text">Create your company administrator account, verify contact OTPs, and select your operational mode in seconds.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="lp-card">
                            <span class="lp-step-tag">Step 02</span>
                            <div class="lp-icon-wrap"><i class="bi bi-palette"></i></div>
                            <h3 class="lp-card-title">Customize</h3>
                            <p class="lp-card-text">Upload your logo, pick component themes and brand colors, configure role permissions, and bind your domain.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="lp-card">
                            <span class="lp-step-tag">Step 03</span>
                            <div class="lp-icon-wrap"><i class="bi bi-rocket-takeoff"></i></div>
                            <h3 class="lp-card-title">Launch</h3>
                            <p class="lp-card-text">Go live immediately on your custom domain and begin onboarding employers, candidates, and hiring pipelines.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 5. Powerful Features (Clean White Cards on Light Slate Background) -->
        <section id="features" class="lp-section lp-section-light">
            <div class="lp-container">
                <div class="text-center mb-5">
                    <div class="lp-section-kicker">Capabilities</div>
                    <h2 class="lp-section-title">Powerful Features</h2>
                    <p class="lp-section-sub mx-auto">Everything your consultancy or staffing team needs to run an isolated job marketplace.</p>
                </div>

                @php
                    $fallbackFeatures = collect([
                        ['name' => 'Custom Domain', 'description' => 'Connect your own domain or subdomain with automated DNS verification and SSL.', 'icon' => 'bi-globe2'],
                        ['name' => 'Resume Builder', 'description' => 'Structured candidate profiles, resume parsing, and clean PDF or DOCX exports.', 'icon' => 'bi-file-earmark-richtext'],
                        ['name' => 'Employer Dashboard', 'description' => 'Dedicated recruiter portal with job posting quotas and applicant stage tracking.', 'icon' => 'bi-building'],
                        ['name' => 'Candidate Profiles', 'description' => 'SEO-friendly @username portfolios, saved openings, and tailored job alerts.', 'icon' => 'bi-person-badge'],
                        ['name' => 'Referral Network', 'description' => 'Funded partner campaigns, duplicate attribution protection, and payout ledgers.', 'icon' => 'bi-diagram-3'],
                        ['name' => 'Analytics', 'description' => 'Real-time pipeline conversion metrics, recruiter leaderboards, and revenue reports.', 'icon' => 'bi-graph-up'],
                    ]);
                    $displayFeatures = ($features ?? collect())->isNotEmpty() ? $features : $fallbackFeatures;
                @endphp

                <div class="row g-4">
                    @foreach($displayFeatures as $feat)
                        <div class="col-lg-4 col-md-6">
                            <div class="lp-card">
                                <div class="lp-icon-wrap"><i class="bi {{ $feat['icon'] }}"></i></div>
                                <h3 class="lp-card-title">{{ $feat['name'] }}</h3>
                                <p class="lp-card-text">{{ $feat['description'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <!-- 6. Why Choose Us (White Background, Two-Column Split) -->
        <section id="why-choose-us" class="lp-section lp-section-white">
            <div class="lp-container">
                <div class="row align-items-center g-5">
                    <div class="col-lg-6">
                        <div class="lp-section-kicker">Why {{ config('app.name', 'Ariseup') }}</div>
                        <h2 class="lp-section-title mb-4">Why Choose Us?</h2>

                        <div class="d-flex flex-column gap-4">
                            <div class="lp-check-item">
                                <span class="lp-check-icon"><i class="bi bi-check-lg"></i></span>
                                <div>
                                    <h3 class="h6 fw-bold mb-1 text-dark">100% White Label</h3>
                                    <p class="lp-card-text">Full brand ownership across custom domains, component layouts, navigation, and portal communications.</p>
                                </div>
                            </div>
                            <div class="lp-check-item">
                                <span class="lp-check-icon"><i class="bi bi-check-lg"></i></span>
                                <div>
                                    <h3 class="h6 fw-bold mb-1 text-dark">No Technical Skills Required</h3>
                                    <p class="lp-card-text">Manage pages, blog articles, pricing cards, and granular staff permissions directly from your admin console.</p>
                                </div>
                            </div>
                            <div class="lp-check-item">
                                <span class="lp-check-icon"><i class="bi bi-check-lg"></i></span>
                                <div>
                                    <h3 class="h6 fw-bold mb-1 text-dark">Scalable Infrastructure</h3>
                                    <p class="lp-card-text">PostgreSQL multi-tenant isolation, Redis domain caching, and queue-backed bulk resume imports built for growth.</p>
                                </div>
                            </div>
                            <div class="lp-check-item">
                                <span class="lp-check-icon"><i class="bi bi-check-lg"></i></span>
                                <div>
                                    <h3 class="h6 fw-bold mb-1 text-dark">24/7 Support &amp; Governance</h3>
                                    <p class="lp-card-text">Structured onboarding, Stripe webhook billing automation, and double-entry credit wallet auditing.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <img src="https://images.unsplash.com/photo-1600880292203-757bb62b4baf?ixlib=rb-4.0.3&auto=format&fit=crop&w=1000&q=80"
                             class="lp-split-img"
                             alt="Recruitment team collaborating">
                    </div>
                </div>
            </div>
        </section>

        <!-- 7. Platform Statistics (Clean Dark Navy Emphasis Band) -->
        <section class="lp-stats-band">
            <div class="lp-container">
                <div class="row g-3 text-center">
                    <div class="col-6 col-lg-3 lp-stats-col">
                        <div class="lp-stats-item">
                            <div class="lp-stats-num">{{ number_format($stats['jobs'] ?? 0) }}</div>
                            <div class="lp-stats-label">Job Postings</div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3 lp-stats-col">
                        <div class="lp-stats-item">
                            <div class="lp-stats-num">{{ number_format($stats['portals'] ?? 0) }}</div>
                            <div class="lp-stats-label">Hosted Portals</div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3 lp-stats-col">
                        <div class="lp-stats-item">
                            <div class="lp-stats-num">{{ number_format(($stats['employers'] ?? 0) + ($stats['candidates'] ?? 0)) }}</div>
                            <div class="lp-stats-label">Active Users</div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3 lp-stats-col">
                        <div class="lp-stats-item">
                            <div class="lp-stats-num">{{ number_format($stats['countries'] ?? 0) }}</div>
                            <div class="lp-stats-label">Supported Countries</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 8. Simple Pricing (White Background, Dynamic Plans) -->
        <section id="pricing" class="lp-section lp-section-white">
            <div class="lp-container">
                <div class="text-center mb-5">
                    <div class="lp-section-kicker">Pricing</div>
                    <h2 class="lp-section-title">Simple Pricing</h2>
                    <p class="lp-section-sub mx-auto">Transparent subscription plans scaled for boutique agencies and enterprise networks.</p>
                </div>

                @if(($plans ?? collect())->isNotEmpty())
                    <div class="row g-4 justify-content-center">
                        @foreach($plans as $idx => $plan)
                            @php
                                $isPopular = ($plans->count() >= 2 && $idx === 1) || $plan->tier === 'professional';
                                $isCustom = (float) $plan->price_monthly <= 0 && $plan->tier === 'enterprise';
                            @endphp
                            <div class="col-lg-4 col-md-6">
                                <div class="lp-pricing-card {{ $isPopular ? 'is-popular' : '' }}">
                                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                        <h3 class="h5 fw-bold text-dark mb-0">{{ $plan->name }}</h3>
                                        @if($isPopular)
                                            <span class="lp-popular-pill">Most Popular</span>
                                        @endif
                                    </div>
                                    @if($plan->description)
                                        <p class="small text-muted mb-4">{{ $plan->description }}</p>
                                    @endif

                                    <div class="pb-4 mb-4 border-bottom">
                                        @if($isCustom)
                                            <div class="lp-price-amount text-primary">Custom</div>
                                            <div class="small text-muted mt-1">Tailored volume limits</div>
                                        @else
                                            <div class="d-flex align-items-baseline gap-1">
                                                <span class="small fw-semibold text-muted">{{ $plan->currency ?? 'INR' }}</span>
                                                <span class="lp-price-amount">{{ number_format((float) $plan->price_monthly, 0) }}</span>
                                                <span class="small text-muted">/ month</span>
                                            </div>
                                            @if((float) $plan->price_yearly > 0)
                                                <div class="small text-muted mt-1">{{ $plan->currency ?? 'INR' }} {{ number_format((float) $plan->price_yearly, 0) }} billed yearly</div>
                                            @endif
                                        @endif
                                    </div>

                                    <ul class="list-unstyled d-flex flex-column gap-2 small text-secondary mb-4 flex-grow-1">
                                        <li class="d-flex align-items-center gap-2">
                                            <i class="bi bi-check-circle-fill text-primary"></i>
                                            <span>{{ $plan->allow_custom_domain ? 'Custom Domain + SSL' : ($plan->allow_company_subdomain ? 'Branded Subdomain' : 'Standard Portal Access') }}</span>
                                        </li>
                                        <li class="d-flex align-items-center gap-2">
                                            <i class="bi bi-check-circle-fill text-primary"></i>
                                            <span>{{ $plan->max_job_posts ? 'Up to ' . number_format($plan->max_job_posts) . ' Active Jobs' : 'Unlimited Job Listings' }}</span>
                                        </li>
                                        <li class="d-flex align-items-center gap-2">
                                            <i class="bi bi-check-circle-fill text-primary"></i>
                                            <span>{{ $plan->max_approved_candidates ? number_format($plan->max_approved_candidates) . ' Approved Candidates' : 'Unlimited Candidates' }}</span>
                                        </li>
                                        <li class="d-flex align-items-center gap-2">
                                            <i class="bi bi-check-circle-fill text-primary"></i>
                                            <span>{{ number_format((int) ($plan->resume_unlock_credits ?? 0)) }} Resume Unlock Credits</span>
                                        </li>
                                        <li class="d-flex align-items-center gap-2">
                                            <i class="bi {{ ($plan->referral_job_limit === null || $plan->referral_job_limit > 0) ? 'bi-check-circle-fill text-primary' : 'bi-dash-circle text-muted' }}"></i>
                                            <span>{{ ($plan->referral_job_limit === null || $plan->referral_job_limit > 0) ? 'Referral Partner System' : 'Standard Recruitment Only' }}</span>
                                        </li>
                                    </ul>

                                    @if($isCustom)
                                        <a href="{{ route('contact') }}" class="lp-btn-secondary w-100">Contact Sales</a>
                                    @else
                                        <a href="{{ route('company.register', ['plan' => $plan->slug]) }}"
                                           class="{{ $isPopular ? 'lp-btn-primary' : 'lp-btn-secondary' }} w-100">
                                            Get Started
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="row justify-content-center">
                        <div class="col-md-6">
                            <div class="lp-pricing-card text-center">
                                <h3 class="h5 fw-bold mb-2">Flexible SaaS Subscriptions</h3>
                                <p class="small text-muted mb-4">Contact our sales team or register your company to preview available platform tiers.</p>
                                <div class="d-flex justify-content-center gap-2">
                                    <a href="{{ route('company.register') }}" class="lp-btn-primary">Start Free Trial</a>
                                    <a href="{{ route('contact') }}" class="lp-btn-secondary">Contact Sales</a>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </section>

        <!-- 9. Verified Portals / Platform Highlights (Light Background, Authentic DB Data) -->
        <section id="clients" class="lp-section lp-section-light">
            <div class="lp-container">
                <div class="text-center mb-5">
                    <div class="lp-section-kicker">Ecosystem</div>
                    <h2 class="lp-section-title">
                        {{ ($partnerHighlights ?? collect())->isNotEmpty() ? 'Featured Agency Portals' : 'Trusted Platform Architecture' }}
                    </h2>
                    <p class="lp-section-sub mx-auto">
                        {{ ($partnerHighlights ?? collect())->isNotEmpty()
                            ? 'Explore verified recruitment portals powered by ' . config('app.name', 'Ariseup') . '.'
                            : 'Built for agency speed, tenant privacy, and reliable recruitment fulfillment.' }}
                    </p>
                </div>

                @if(($partnerHighlights ?? collect())->isNotEmpty())
                    <div class="row g-4">
                        @foreach($partnerHighlights as $partner)
                            <div class="col-lg-4 col-md-6">
                                <div class="lp-card d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="d-flex align-items-center gap-3 mb-3">
                                            @if($partner->logo_url)
                                                <img src="{{ $partner->logo_url }}" alt="{{ $partner->name }}" class="rounded-3 border" style="width: 44px; height: 44px; object-fit: cover;">
                                            @else
                                                <span class="lp-icon-wrap mb-0" style="width: 44px; height: 44px; font-size: 18px;"><i class="bi bi-building"></i></span>
                                            @endif
                                            <div>
                                                <h3 class="h6 fw-bold text-dark mb-0">{{ $partner->name }}</h3>
                                                <span class="small text-muted">{{ $partner->industry ?: 'Recruitment Agency' }}</span>
                                            </div>
                                        </div>
                                        <p class="lp-card-text">{{ \Illuminate\Support\Str::limit($partner->about_us, 145) }}</p>
                                    </div>
                                    @if($partner->city || $partner->country)
                                        <div class="mt-3 pt-3 border-top small text-muted">
                                            <i class="bi bi-geo-alt me-1"></i>{{ collect([$partner->city, $partner->country])->filter()->implode(', ') }}
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="row g-4">
                        <div class="col-lg-4 col-md-6">
                            <div class="lp-card">
                                <div class="lp-icon-wrap"><i class="bi bi-shield-lock"></i></div>
                                <h3 class="lp-card-title">Strict Tenant Isolation</h3>
                                <p class="lp-card-text">Every agency portal keeps employers, candidates, applications, wallets, and custom domains strictly isolated.</p>
                            </div>
                        </div>
                        <div class="col-lg-4 col-md-6">
                            <div class="lp-card">
                                <div class="lp-icon-wrap"><i class="bi bi-kanban"></i></div>
                                <h3 class="lp-card-title">Unified ATS &amp; Interviews</h3>
                                <p class="lp-card-text">Review applicants cleanly, schedule interviews with .ics calendar attachments, and issue offer letters seamlessly.</p>
                            </div>
                        </div>
                        <div class="col-lg-4 col-md-12">
                            <div class="lp-card">
                                <div class="lp-icon-wrap"><i class="bi bi-credit-card-2-front"></i></div>
                                <h3 class="lp-card-title">Stripe &amp; Credit Ledger</h3>
                                <p class="lp-card-text">Automated subscription renewals, double-entry credit wallets, and cross-company resume reward tracking.</p>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </section>

        <!-- 10. Clean Blue Call-to-Action -->
        <section class="lp-cta-section text-center">
            <div class="lp-container">
                <h2 class="lp-cta-title">Ready to Launch Your Own Job Portal?</h2>
                <p class="mx-auto mb-4 text-white-50" style="max-width: 560px; font-size: 1.05rem;">
                    Start your company onboarding today with instant subdomain provisioning, SSL certificates, and role-based portal controls.
                </p>
                <div class="d-flex flex-wrap justify-content-center gap-3">
                    <a href="{{ route('company.register') }}" class="lp-cta-btn-white">
                        Start Free Trial <i class="bi bi-arrow-right"></i>
                    </a>
                    <a href="{{ route('contact') }}" class="lp-cta-btn-ghost">
                        Contact Sales
                    </a>
                </div>
            </div>
        </section>
    </main>

    <!-- 11. Four-Column Dark Navy Footer -->
    <footer class="lp-footer">
        <div class="lp-footer-main">
            <div class="lp-container">
                <div class="row g-4">
                    <div class="col-lg-4 col-md-6">
                        <a href="{{ route('home') }}" class="d-inline-flex align-items-center gap-2 text-white text-decoration-none fw-bold fs-5">
                            <span class="lp-brand-mark"><i class="bi bi-briefcase-fill"></i></span>
                            <span>{{ config('app.name', 'Ariseup') }}</span>
                        </a>
                        <p class="mt-3 small" style="max-width: 320px; line-height: 1.65;">
                            Multi-tenant white-label job portal SaaS built for staffing agencies, consultancies, and talent marketplaces.
                        </p>
                        @php
                            $socials = array_filter([
                                'twitter-x' => config('app.social_twitter'),
                                'facebook' => config('app.social_facebook'),
                                'instagram' => config('app.social_instagram'),
                                'linkedin' => config('app.social_linkedin'),
                            ], fn ($url) => !empty($url) && $url !== '#');
                        @endphp
                        @if(!empty($socials))
                            <div class="d-flex gap-2 mt-3">
                                @foreach($socials as $icon => $url)
                                    <a href="{{ $url }}" target="_blank" rel="noopener"
                                       class="btn btn-sm rounded-3 text-white-50 border border-secondary border-opacity-25">
                                        <i class="bi bi-{{ $icon }}"></i>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="col-lg-2 col-md-6 col-6">
                        <h4 class="lp-footer-heading">Company</h4>
                        <ul class="lp-footer-list">
                            <li><a href="{{ route('home') }}">Home</a></li>
                            <li><a href="#features">Features</a></li>
                            <li><a href="#pricing">Pricing</a></li>
                            <li><a href="{{ route('blog.index') }}">Blog</a></li>
                            <li><a href="{{ route('contact') }}">Contact</a></li>
                        </ul>
                    </div>

                    <div class="col-lg-3 col-md-6 col-6">
                        <h4 class="lp-footer-heading">Solutions</h4>
                        <ul class="lp-footer-list">
                            <li><a href="#how-it-works">White-Label Portal</a></li>
                            <li><a href="#features">Resume Builder</a></li>
                            <li><a href="#features">Job Posting &amp; ATS</a></li>
                            <li><a href="#features">Referral Network</a></li>
                            <li><a href="{{ route('company.register') }}">Start Free Trial</a></li>
                        </ul>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <h4 class="lp-footer-heading">Get In Touch</h4>
                        <ul class="lp-footer-list">
                            <li class="d-flex align-items-start gap-2">
                                <i class="bi bi-geo-alt text-white mt-1"></i>
                                <span>{{ config('app.address_line1', 'Remote-First SaaS Platform') }}</span>
                            </li>
                            <li class="d-flex align-items-center gap-2">
                                <i class="bi bi-telephone text-white"></i>
                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', (string) config('app.contact_phone', '+91 98765 43210')) }}">
                                    {{ config('app.contact_phone', '+91 98765 43210') }}
                                </a>
                            </li>
                            <li class="d-flex align-items-center gap-2">
                                <i class="bi bi-envelope text-white"></i>
                                <a href="mailto:{{ config('app.contact_email', 'support@ariseup.in') }}">
                                    {{ config('app.contact_email', 'support@ariseup.in') }}
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="lp-footer-bottom">
            <div class="lp-container d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>&copy; {{ date('Y') }} {{ config('app.name', 'Ariseup') }}. All Rights Reserved.</div>
                <div class="d-flex flex-wrap gap-3">
                    <a href="{{ route('contact') }}">Support</a>
                    <a href="{{ route('company.register') }}">Company Onboarding</a>
                    <a href="{{ route('company.login') }}">Company Sign In</a>
                </div>
            </div>
        </div>
    </footer>

    <script src="{{ asset('frontend-assets/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
</body>

</html>
