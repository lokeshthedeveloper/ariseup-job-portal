@extends('company.layouts.app')

@php
    $isRazorpay = ($session->gateway ?? 'stripe') === 'razorpay';
    $activeConfig = $isRazorpay ? $razorpayConfig : $stripeConfig;
    $gatewayLabel = $isRazorpay ? 'Razorpay' : 'Stripe';
@endphp

@section('title', $gatewayLabel.' Payment Gateway')
@section('page-title', $gatewayLabel.' Payment Gateway Checkout')
@section('page-subtitle', 'Complete checkout securely to activate or switch your company subscription plan.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('company.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('company.subscription.index') }}">Subscription &amp; Billing</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $gatewayLabel }} Checkout</li>
@endsection

@section('page-actions')
    <a href="{{ route('company.subscription.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="fa-solid fa-arrow-left"></i> Back to Billing
    </a>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center py-3">
                <div>
                    <h5 class="mb-0"><i class="fa-regular fa-credit-card me-2"></i>{{ $gatewayLabel }} Checkout ({{ strtoupper($session->mode) }} Mode)</h5>
                    <small class="text-white-50">Session: {{ $session->session_token }}</small>
                </div>
                <span class="badge bg-{{ $activeConfig['live_configured'] ? 'success' : 'warning text-dark' }}">
                    {{ $activeConfig['live_configured'] ? "{$gatewayLabel} API Ready" : "{$gatewayLabel} Key Not Set" }}
                </span>
            </div>
            <div class="card-body p-4">
                @if($isRazorpay)
                    @if($razorpayConfig['live_configured'])
                        <div class="alert alert-success small mb-4">
                            Razorpay API credentials are configured. Click <strong>Pay with Razorpay Checkout</strong> below to complete UPI / Card / NetBanking payment securely.
                        </div>
                    @else
                        <div class="alert alert-warning small mb-4">
                            <strong>Razorpay API Keys are not set yet.</strong> Set <code>RAZORPAY_KEY_ID</code> and <code>RAZORPAY_KEY_SECRET</code> in <code>main-admin/.env</code> or configure them in <strong>Super Admin &rarr; Billing</strong> for Live/Test Razorpay Checkout.
                        </div>
                    @endif
                @else
                    @if($stripeConfig['live_configured'])
                        <div class="alert alert-success small mb-4">
                            Stripe API credentials are configured. Click <strong>Pay on Stripe Website</strong> below to continue to <code>checkout.stripe.com</code>.
                        </div>
                    @else
                        <div class="alert alert-warning small mb-4">
                            <strong>Stripe API Secret Key is not set yet.</strong> To redirect the Pay button to <code>checkout.stripe.com</code>, add your Stripe Test/Live key (<code>STRIPE_SECRET=sk_test_...</code> or <code>sk_live_...</code>) in <code>main-admin/.env</code> or configure it in <strong>Super Admin &rarr; Billing</strong>.
                        </div>
                    @endif
                @endif

                <div class="border rounded p-3 bg-light mb-4">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Company</span>
                        <strong>{{ $company->name }}</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Plan &amp; Action</span>
                        <strong>{{ $session->plan?->name }} ({{ ucfirst($session->action_type) }})</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Billing Cycle</span>
                        <span class="text-capitalize">{{ $session->billing_cycle }}</span>
                    </div>
                    @if($isRazorpay && $session->razorpay_order_id)
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Razorpay Order ID</span>
                            <code>{{ $session->razorpay_order_id }}</code>
                        </div>
                    @endif
                    <hr class="my-2">
                    <div class="d-flex justify-content-between small mb-1">
                        <span>Plan Price</span>
                        <span>{{ $session->currency }} {{ number_format((float) $session->amount, 2) }}</span>
                    </div>
                    <div class="d-flex justify-content-between small mb-2">
                        <span>Tax ({{ number_format((float) ($activeConfig['tax_rate'] * 100), 0) }}%)</span>
                        <span>{{ $session->currency }} {{ number_format((float) $session->tax_amount, 2) }}</span>
                    </div>
                    <div class="d-flex justify-content-between fs-5 fw-bold text-primary">
                        <span>Total Payable</span>
                        <span>{{ $session->currency }} {{ number_format((float) $session->total_amount, 2) }}</span>
                    </div>
                </div>

                @if($session->status === 'completed')
                    <div class="alert alert-success mb-0">
                        This checkout session is already completed.
                        <a href="{{ route('company.subscription.index') }}" class="alert-link">Return to Subscription &amp; Billing</a>
                    </div>
                @else
                    @if($isRazorpay)
                        @if($razorpayConfig['live_configured'] && $session->razorpay_order_id && $session->mode === 'live')
                            <form id="razorpayVerifyForm" action="{{ route('company.subscription.gateway.verify-razorpay', $session->session_token) }}" method="POST" class="mb-3">
                                @csrf
                                <input type="hidden" name="razorpay_order_id" id="rzpOrderId">
                                <input type="hidden" name="razorpay_payment_id" id="rzpPaymentId">
                                <input type="hidden" name="razorpay_signature" id="rzpSignature">
                                <button type="button" id="razorpayPayBtn" class="btn btn-primary w-100 fw-semibold py-2">
                                    <i class="fa-solid fa-bolt me-1"></i>
                                    Pay {{ $session->currency }} {{ number_format((float) $session->total_amount, 2) }} with Razorpay Checkout
                                </button>
                            </form>
                            <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
                            <script>
                                document.getElementById('razorpayPayBtn')?.addEventListener('click', function () {
                                    var options = {
                                        key: @json($razorpayConfig['public_key']),
                                        amount: {{ (int) round(((float) $session->total_amount) * 100) }},
                                        currency: @json($session->currency),
                                        name: @json($company->name),
                                        description: @json(($session->plan?->name ?? 'Subscription').' ('.ucfirst($session->billing_cycle).')'),
                                        order_id: @json($session->razorpay_order_id),
                                        prefill: {
                                            name: @json($company->contact_name ?? $company->name),
                                            email: @json($company->company_email ?? $company->email)
                                        },
                                        handler: function (response) {
                                            document.getElementById('rzpOrderId').value = response.razorpay_order_id;
                                            document.getElementById('rzpPaymentId').value = response.razorpay_payment_id;
                                            document.getElementById('rzpSignature').value = response.razorpay_signature;
                                            document.getElementById('razorpayVerifyForm').submit();
                                        }
                                    };
                                    var rzp = new Razorpay(options);
                                    rzp.open();
                                });
                            </script>
                        @endif
                    @else
                        <form action="{{ route('company.subscription.gateway.redirect', $session->session_token) }}" method="POST" class="mb-3">
                            @csrf
                            <button type="submit" class="btn btn-primary w-100 fw-semibold py-2">
                                <i class="fa-solid fa-arrow-up-right-from-square me-1"></i>
                                Pay {{ $session->currency }} {{ number_format((float) $session->total_amount, 2) }} on Stripe Website (checkout.stripe.com)
                            </button>
                        </form>
                    @endif

                    <hr class="my-3">
                    <div class="small text-muted fw-semibold mb-2">Local Dev Sandbox Simulator (No Live {{ $gatewayLabel }} Charge)</div>
                    <form action="{{ route('company.subscription.gateway.complete', $session->session_token) }}" method="POST" class="mb-2">
                        @csrf
                        <input type="hidden" name="outcome" value="paid">
                        <input type="hidden" name="card_last4" value="{{ $isRazorpay ? 'upi_test' : '4242' }}">
                        <button type="submit" class="btn btn-outline-success btn-sm w-100 fw-semibold">
                            Simulate Paid &amp; {{ $session->action_type === 'switch' ? 'Switch Plan' : 'Activate Plan' }} ({{ $isRazorpay ? 'Test UPI / Razorpay' : 'Test Card •••• 4242' }})
                        </button>
                    </form>

                    <div class="d-flex gap-2">
                        <form action="{{ route('company.subscription.gateway.complete', $session->session_token) }}" method="POST" class="flex-fill">
                            @csrf
                            <input type="hidden" name="outcome" value="failed">
                            <button type="submit" class="btn btn-outline-danger btn-sm w-100">Simulate Payment Failed</button>
                        </form>
                        <form action="{{ route('company.subscription.gateway.complete', $session->session_token) }}" method="POST" class="flex-fill">
                            @csrf
                            <input type="hidden" name="outcome" value="cancelled">
                            <button type="submit" class="btn btn-outline-secondary btn-sm w-100">Cancel &amp; Go Back</button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
