@extends('company.layouts.app')

@section('title', 'Subscription & Billing')
@section('page-title', 'Subscription & Billing')
@section('page-subtitle', 'Manage your company SaaS plan, Stripe & Razorpay checkout sessions, recruiter/employee sub-packages, and billing invoices.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('company.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Subscription &amp; Billing</li>
@endsection

@section('page-actions')
    <a href="{{ route('company.wallet.index') }}" class="btn btn-outline-primary btn-sm">
        <i class="fa-solid fa-wallet"></i> Credit Wallet
    </a>
@endsection

@section('content')
<div class="card mb-4">
    <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h5 class="mb-1">Current Plan: <strong>{{ $usage['plan']?->name ?? 'Unassigned (Standard)' }}</strong></h5>
            <div class="text-muted small">
                Jobs: {{ $usage['jobs_used'] }} / {{ $usage['jobs_limit'] ?? 'Unlimited' }} &middot;
                Approved Candidates: {{ $usage['approved_candidates_used'] }} / {{ $usage['approved_candidates_limit'] ?? 'Unlimited' }} &middot;
                Employers: {{ $usage['employers_used'] }} / {{ $usage['employers_limit'] ?? 'Unlimited' }} &middot;
                Sub-Recruiters: {{ $usage['sub_recruiters_used'] }} / {{ $usage['sub_recruiters_limit'] ?? 'Unlimited' }}
            </div>
            @if($activeSubscription?->ends_at)
                <div class="small text-muted mt-1">
                    Valid until {{ $activeSubscription->ends_at->format('d M Y') }}
                    @if($activeSubscription->grace_period_ends_at)
                        <span class="text-danger fw-semibold"> &middot; Grace period ends {{ $activeSubscription->grace_period_ends_at->format('d M Y') }}</span>
                    @endif
                </div>
            @endif
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="{{ $company->subscription_status === 'active' ? 'cp-badge-soft-success' : ($company->subscription_status === 'grace_period' ? 'cp-badge-soft-warning' : 'cp-badge-soft-secondary') }}">
                {{ ucfirst(str_replace('_', ' ', $company->subscription_status ?? 'trial')) }}
            </span>
            @if($activeSubscription)
                <form action="{{ route('company.subscription.cancel') }}" method="POST" onsubmit="return confirm('Cancel auto-renewal for your active subscription?');">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-danger">Cancel Renewal</button>
                </form>
            @endif
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="alert alert-{{ $stripeConfig['is_enabled'] ? ($stripeConfig['mode'] === 'live' ? 'success' : 'info') : 'secondary' }} mb-0 h-100 d-flex justify-content-between align-items-center gap-2">
            <div class="small">
                <strong>Stripe Payment Gateway:</strong>
                @if(!$stripeConfig['is_enabled'])
                    Disabled {{ !$stripeConfig['env_enabled'] ? 'via .env (STRIPE_ENABLED=false)' : 'by Platform Admin' }}.
                @elseif($stripeConfig['mode'] === 'live')
                    Connected to <strong>Stripe Website Checkout (checkout.stripe.com)</strong>.
                @else
                    Running in <strong>Built-in Sandbox Test Mode</strong> (set <code>STRIPE_SECRET=sk_test_...</code> in <code>.env</code> or Super Admin &rarr; Billing to redirect directly to <code>checkout.stripe.com</code>).
                @endif
            </div>
            <span class="badge bg-{{ $stripeConfig['is_enabled'] ? 'dark' : 'danger' }}">
                {{ $stripeConfig['is_enabled'] ? strtoupper($stripeConfig['mode']) : 'DISABLED' }}
            </span>
        </div>
    </div>
    <div class="col-md-6">
        <div class="alert alert-{{ $razorpayConfig['is_enabled'] ? ($razorpayConfig['mode'] === 'live' ? 'success' : 'info') : 'secondary' }} mb-0 h-100 d-flex justify-content-between align-items-center gap-2">
            <div class="small">
                <strong>Razorpay Payment Gateway:</strong>
                @if(!$razorpayConfig['is_enabled'])
                    Disabled {{ !$razorpayConfig['env_enabled'] ? 'via .env (RAZORPAY_ENABLED=false)' : 'by Platform Admin' }}.
                @elseif($razorpayConfig['mode'] === 'live')
                    Connected to <strong>Razorpay Checkout (UPI / Cards / NetBanking)</strong>.
                @else
                    Running in <strong>Built-in Sandbox Test Mode</strong> (set <code>RAZORPAY_KEY_ID</code> &amp; <code>RAZORPAY_KEY_SECRET</code> in <code>.env</code> or Super Admin &rarr; Billing).
                @endif
            </div>
            <span class="badge bg-{{ $razorpayConfig['is_enabled'] ? 'dark' : 'danger' }}">
                {{ $razorpayConfig['is_enabled'] ? strtoupper($razorpayConfig['mode']) : 'DISABLED' }}
            </span>
        </div>
    </div>
</div>

<h5 class="mb-3 fw-semibold">Available Platform Plans</h5>
<div class="row g-3 mb-4">
    @foreach($platformPlans as $plan)
        @php
            $isCurrentPlan = (int) $company->subscription_plan_id === (int) $plan->id;
            $hasAnyPlan = !empty($company->subscription_plan_id);
            $actionType = ($hasAnyPlan && !$isCurrentPlan) ? 'switch' : 'activate';
        @endphp
        <div class="col-md-4">
            <div class="card h-100 {{ $isCurrentPlan ? 'border-success' : '' }}">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <h5 class="mb-0 fw-semibold">{{ $plan->name }}</h5>
                        @if($isCurrentPlan)
                            <span class="cp-badge-soft-success">Current</span>
                        @endif
                    </div>
                    <div class="fs-4 fw-bold text-primary mb-2">{{ $plan->currency }} {{ number_format((float) $plan->price_monthly, 2) }}/mo</div>
                    <p class="small text-muted">{{ $plan->description }}</p>
                    <ul class="small list-unstyled mb-3 flex-grow-1 d-flex flex-column gap-1">
                        <li>Jobs: {{ $plan->max_job_posts ?? 'Unlimited' }} &middot; Candidates: {{ $plan->max_approved_candidates ?? 'Unlimited' }}</li>
                        <li>Employers: {{ $plan->max_employers ?? 'Unlimited' }} &middot; Staff: {{ $plan->max_staff_accounts ?? 'Unlimited' }}</li>
                        <li>Unlock Credits: {{ $plan->resume_unlock_credits ?? '0' }} &middot; Email: {{ $plan->email_credits ?? '0' }} &middot; SMS: {{ $plan->sms_credits ?? '0' }}</li>
                        <li>Cross-Company Search: {{ $plan->allow_cross_company_search ? 'Included' : 'No' }} &middot; Custom Domain: {{ $plan->allow_custom_domain ? 'Included' : 'No' }}</li>
                    </ul>

                    @if($stripeConfig['is_enabled'])
                        <form action="{{ route('company.subscription.checkout') }}" method="POST" class="d-grid gap-2 mb-2">
                            @csrf
                            <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                            <input type="hidden" name="action_type" value="{{ $actionType }}">
                            <input type="hidden" name="gateway" value="stripe">
                            <select name="billing_cycle" class="form-select form-select-sm">
                                <option value="monthly">Monthly ({{ $plan->currency }} {{ number_format((float) $plan->price_monthly, 0) }})</option>
                                <option value="quarterly">Quarterly ({{ $plan->currency }} {{ number_format($plan->priceForInterval('quarterly'), 0) }})</option>
                                <option value="yearly">Yearly ({{ $plan->currency }} {{ number_format((float) $plan->price_yearly, 0) }})</option>
                            </select>
                            <button type="submit" class="btn btn-sm btn-{{ $isCurrentPlan ? 'dark' : 'primary' }}">
                                <i class="fa-regular fa-credit-card me-1"></i>
                                @if($isCurrentPlan)
                                    Renew via Stripe ({{ ucfirst($stripeConfig['mode']) }})
                                @elseif($hasAnyPlan)
                                    Switch Plan with Stripe ({{ ucfirst($stripeConfig['mode']) }})
                                @else
                                    Activate Plan with Stripe ({{ ucfirst($stripeConfig['mode']) }})
                                @endif
                            </button>
                        </form>
                    @endif

                    @if($razorpayConfig['is_enabled'])
                        <form action="{{ route('company.subscription.checkout') }}" method="POST" class="d-grid gap-2 mb-2">
                            @csrf
                            <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                            <input type="hidden" name="action_type" value="{{ $actionType }}">
                            <input type="hidden" name="gateway" value="razorpay">
                            <select name="billing_cycle" class="form-select form-select-sm">
                                <option value="monthly">Monthly ({{ $plan->currency }} {{ number_format((float) $plan->price_monthly, 0) }})</option>
                                <option value="quarterly">Quarterly ({{ $plan->currency }} {{ number_format($plan->priceForInterval('quarterly'), 0) }})</option>
                                <option value="yearly">Yearly ({{ $plan->currency }} {{ number_format((float) $plan->price_yearly, 0) }})</option>
                            </select>
                            <button type="submit" class="btn btn-sm btn-outline-primary">
                                <i class="fa-solid fa-bolt me-1"></i>
                                @if($isCurrentPlan)
                                    Renew via Razorpay ({{ ucfirst($razorpayConfig['mode']) }})
                                @elseif($hasAnyPlan)
                                    Switch Plan with Razorpay ({{ ucfirst($razorpayConfig['mode']) }})
                                @else
                                    Activate Plan with Razorpay ({{ ucfirst($razorpayConfig['mode']) }})
                                @endif
                            </button>
                        </form>
                    @endif

                    <form action="{{ $actionType === 'switch' ? route('company.subscription.change') : route('company.subscription.subscribe') }}" method="POST" class="d-grid gap-2">
                        @csrf
                        <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                        <select name="billing_cycle" class="form-select form-select-sm">
                            <option value="monthly">Monthly ({{ $plan->currency }} {{ number_format((float) $plan->price_monthly, 0) }})</option>
                            <option value="quarterly">Quarterly ({{ $plan->currency }} {{ number_format($plan->priceForInterval('quarterly'), 0) }})</option>
                            <option value="yearly">Yearly ({{ $plan->currency }} {{ number_format((float) $plan->price_yearly, 0) }})</option>
                        </select>
                        <input type="hidden" name="gateway" value="manual">
                        <button type="submit" class="btn btn-sm btn-outline-{{ $isCurrentPlan ? 'success' : 'secondary' }}">
                            {{ $isCurrentPlan ? 'Quick Renew (Direct Invoice)' : ($hasAnyPlan ? 'Quick Switch (Direct Invoice)' : 'Quick Activate (Direct Invoice)') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @endforeach
</div>

@canFeature('tenant_subscriptions.manage_packages')
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0">Recruiter &amp; Employee Sub-Packages</h5>
        <small class="text-muted">Allocations cannot exceed your company's Super Admin plan entitlements.</small>
    </div>
    <div class="card-body">
        <form action="{{ route('company.subscription.packages.store') }}" method="POST" class="row g-2 mb-4">
            @csrf
            <div class="col-md-3"><input type="text" name="name" class="form-control form-control-sm" placeholder="Package Name" required></div>
            <div class="col-md-2">
                <select name="target_role" class="form-select form-select-sm">
                    <option value="recruiter">Recruiter</option>
                    <option value="employer">Employer</option>
                    <option value="employee">Candidate</option>
                    <option value="referral">Referral Partner</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="tier" class="form-select form-select-sm">
                    <option value="basic">Basic</option>
                    <option value="professional">Professional</option>
                    <option value="enterprise">Enterprise</option>
                    <option value="custom">Custom</option>
                </select>
            </div>
            <div class="col-md-2"><input type="number" step="0.01" name="price_monthly" class="form-control form-control-sm" placeholder="Monthly Price" required></div>
            <div class="col-md-2"><input type="number" step="0.01" name="price_yearly" class="form-control form-control-sm" placeholder="Yearly Price" required></div>
            <div class="col-md-1 d-grid"><button type="submit" class="btn btn-sm btn-primary">Add</button></div>
            <div class="col-md-2"><input type="number" name="resume_unlock_credits" class="form-control form-control-sm" placeholder="Unlock Credits"></div>
            <div class="col-md-2"><input type="number" name="email_credits" class="form-control form-control-sm" placeholder="Email Credits"></div>
            <div class="col-md-2"><input type="number" name="sms_credits" class="form-control form-control-sm" placeholder="SMS Credits"></div>
            <div class="col-md-2"><input type="number" name="max_job_posts" class="form-control form-control-sm" placeholder="Job Quota"></div>
            <div class="col-md-2"><input type="number" name="max_resume_downloads" class="form-control form-control-sm" placeholder="Download Quota"></div>
            <div class="col-md-2"><input type="number" name="custom_duration_days" class="form-control form-control-sm" placeholder="Duration Days"></div>
        </form>

        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Role</th>
                        <th>Credits (Unlock/Email/SMS)</th>
                        <th>Quotas</th>
                        <th>Pricing</th>
                        <th style="width: 100px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($subPackages as $pkg)
                        <tr>
                            <td class="fw-medium">{{ $pkg->name }}</td>
                            <td>{{ ucfirst($pkg->target_role) }}</td>
                            <td class="small">{{ $pkg->resume_unlock_credits ?? 0 }} / {{ $pkg->email_credits ?? 0 }} / {{ $pkg->sms_credits ?? 0 }}</td>
                            <td class="small">Jobs: {{ $pkg->max_job_posts ?? 'Cap' }}</td>
                            <td>{{ $pkg->currency }} {{ number_format((float) $pkg->price_monthly, 2) }}/mo</td>
                            <td>
                                <form action="{{ route('company.subscription.packages.destroy', $pkg) }}" method="POST" onsubmit="return confirm('Remove this sub-package?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-muted text-center py-3">No sub-packages created yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endcanFeature

<div class="card">
    <div class="card-header"><h5 class="mb-0">Billing Invoices</h5></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Invoice #</th>
                        <th>Issued</th>
                        <th>Subtotal</th>
                        <th>Tax</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>PDF</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($invoices as $inv)
                        <tr>
                            <td class="fw-semibold">{{ $inv->invoice_number }}</td>
                            <td>{{ $inv->issued_at?->format('d M Y') ?? '—' }}</td>
                            <td>{{ $inv->currency }} {{ number_format((float) $inv->subtotal, 2) }}</td>
                            <td>{{ $inv->currency }} {{ number_format((float) $inv->tax_amount, 2) }}</td>
                            <td class="fw-bold">{{ $inv->currency }} {{ number_format((float) $inv->total_amount, 2) }}</td>
                            <td>
                                <span class="{{ $inv->status === 'refunded' ? 'cp-badge-soft-warning' : 'cp-badge-soft-success' }}">
                                    {{ ucfirst($inv->status) }}
                                </span>
                            </td>
                            <td>
                                <a href="{{ route('company.subscription.invoices.pdf', $inv) }}" class="btn btn-sm btn-outline-primary">Download PDF</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No invoices generated yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($invoices->hasPages())
        <div class="card-footer bg-white d-flex justify-content-end">
            {{ $invoices->links() }}
        </div>
    @endif
</div>
@endsection
