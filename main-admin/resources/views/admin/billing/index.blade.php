@extends('layouts.admin')

@section('title', 'Transactions, Invoices & Refunds')
@section('page-title', 'Transactions, Invoices & Refunds')
@section('page-subtitle', 'Configure Stripe & Razorpay gateway credentials, inspect invoices, and process refunds.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Billing &amp; Transactions</li>
@endsection

@section('page-actions')
    @canFeature('transactions_billing.export')
        <a href="{{ route('admin.billing.export') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-download"></i> Export CSV
        </a>
    @endcanFeature
@endsection

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="ap-stat-card">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="ap-stat-label">Total Collected</div>
                    <div class="ap-stat-value text-success mt-1">INR {{ number_format($summary['paid_total'], 2) }}</div>
                </div>
                <span class="ap-stat-icon ap-icon-emerald"><i class="bi bi-currency-rupee"></i></span>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="ap-stat-card">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="ap-stat-label">Total Refunded</div>
                    <div class="ap-stat-value text-danger mt-1">INR {{ number_format($summary['refund_total'], 2) }}</div>
                </div>
                <span class="ap-stat-icon ap-icon-rose"><i class="bi bi-arrow-counterclockwise"></i></span>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="ap-stat-card">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="ap-stat-label">Invoices Issued</div>
                    <div class="ap-stat-value mt-1">{{ $summary['invoice_count'] }}</div>
                </div>
                <span class="ap-stat-icon ap-icon-indigo"><i class="bi bi-receipt"></i></span>
            </div>
        </div>
    </div>
</div>

<!-- Payment Gateways Configuration (Stripe & Razorpay) -->
<div class="row g-4 mb-4">
    <div class="col-xl-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center gap-2">
                <div>
                    <h5 class="mb-0"><i class="bi bi-credit-card-2-front"></i> Stripe Payment Gateway Service</h5>
                    <small class="text-muted">Webhook: <code>{{ url('/api/webhooks/stripe') }}</code></small>
                </div>
                <div class="d-flex gap-1 align-items-center">
                    @if(!$stripeConfig['env_enabled'])
                        <span class="badge bg-danger">.env: STRIPE_ENABLED=false</span>
                    @endif
                    <span class="badge bg-{{ $stripeConfig['live_configured'] && $stripeConfig['mode'] === 'live' ? 'success' : 'warning text-dark' }}">
                        {{ $stripeConfig['mode'] === 'live' && $stripeConfig['live_configured'] ? 'Live Configured' : 'Sandbox Test Gateway' }}
                    </span>
                </div>
            </div>
            <div class="card-body">
                <form action="{{ route('admin.billing.gateways.stripe') }}" method="POST" class="row g-3">
                    @csrf
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Gateway Mode</label>
                        <select name="mode" id="stripeGatewayMode" class="form-select form-select-sm">
                            <option value="sandbox" @selected($stripeConfig['mode'] === 'sandbox')>Sandbox Simulator</option>
                            <option value="live" @selected($stripeConfig['mode'] === 'live')>Stripe Website Checkout (Live/Test)</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Currency</label>
                        <input type="text" name="currency" value="{{ $stripeConfig['currency'] }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tax Rate (%)</label>
                        <input type="number" step="0.01" min="0" max="50" name="tax_rate_pct" value="{{ number_format($stripeConfig['tax_rate'] * 100, 2, '.', '') }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Publishable Key</label>
                        <input type="text" name="public_key" value="{{ $stripeConfig['public_key'] }}" placeholder="pk_test_... or pk_live_..." class="form-control form-control-sm">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Secret Key {{ $stripeConfig['has_saved_secret'] ? '(Configured)' : '(Not Setup)' }}</label>
                        <input type="password" name="secret_key" placeholder="{{ $stripeConfig['has_saved_secret'] ? 'Leave blank to keep saved key' : 'sk_test_... or sk_live_...' }}" class="form-control form-control-sm" oninput="if (this.value.trim().length > 0) { document.getElementById('stripeGatewayMode').value = 'live'; }">
                    </div>
                    <div class="col-md-12">
                        <label class="form-label small fw-semibold">Webhook Secret {{ $stripeConfig['has_saved_webhook_secret'] ? '(Configured)' : '(Not Setup)' }}</label>
                        <input type="password" name="webhook_secret" placeholder="{{ $stripeConfig['has_saved_webhook_secret'] ? 'Leave blank to keep saved secret' : 'whsec_...' }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-12 d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <div class="d-flex gap-3">
                            <div class="form-check">
                                <input type="hidden" name="is_enabled" value="0">
                                <input class="form-check-input" type="checkbox" name="is_enabled" value="1" id="stripeEnabled" @checked($stripeConfig['db_enabled'])>
                                <label class="form-check-label small fw-semibold" for="stripeEnabled">Enable Stripe Gateway</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="clear_keys" value="1" id="clearStripeKeys">
                                <label class="form-check-label small text-danger" for="clearStripeKeys">Clear Keys</label>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Save Stripe Gateway Settings</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-xl-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center gap-2">
                <div>
                    <h5 class="mb-0"><i class="bi bi-wallet2"></i> Razorpay Payment Gateway Service</h5>
                    <small class="text-muted">Webhook: <code>{{ url('/api/webhooks/razorpay') }}</code></small>
                </div>
                <div class="d-flex gap-1 align-items-center">
                    @if(!$razorpayConfig['env_enabled'])
                        <span class="badge bg-danger">.env: RAZORPAY_ENABLED=false</span>
                    @endif
                    <span class="badge bg-{{ $razorpayConfig['live_configured'] && $razorpayConfig['mode'] === 'live' ? 'success' : 'warning text-dark' }}">
                        {{ $razorpayConfig['mode'] === 'live' && $razorpayConfig['live_configured'] ? 'Live Configured' : 'Sandbox Test Gateway' }}
                    </span>
                </div>
            </div>
            <div class="card-body">
                <form action="{{ route('admin.billing.gateways.razorpay') }}" method="POST" class="row g-3">
                    @csrf
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Gateway Mode</label>
                        <select name="mode" id="razorpayGatewayMode" class="form-select form-select-sm">
                            <option value="sandbox" @selected($razorpayConfig['mode'] === 'sandbox')>Sandbox Simulator</option>
                            <option value="live" @selected($razorpayConfig['mode'] === 'live')>Razorpay Checkout (Test/Live)</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Currency</label>
                        <input type="text" name="currency" value="{{ $razorpayConfig['currency'] }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tax Rate (%)</label>
                        <input type="number" step="0.01" min="0" max="50" name="tax_rate_pct" value="{{ number_format($razorpayConfig['tax_rate'] * 100, 2, '.', '') }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Key ID</label>
                        <input type="text" name="public_key" value="{{ $razorpayConfig['public_key'] }}" placeholder="rzp_test_... or rzp_live_..." class="form-control form-control-sm">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Key Secret {{ $razorpayConfig['has_saved_secret'] ? '(Configured)' : '(Not Setup)' }}</label>
                        <input type="password" name="secret_key" placeholder="{{ $razorpayConfig['has_saved_secret'] ? 'Leave blank to keep saved secret' : 'Razorpay Key Secret' }}" class="form-control form-control-sm" oninput="if (this.value.trim().length > 0) { document.getElementById('razorpayGatewayMode').value = 'live'; }">
                    </div>
                    <div class="col-md-12">
                        <label class="form-label small fw-semibold">Webhook Secret {{ $razorpayConfig['has_saved_webhook_secret'] ? '(Configured)' : '(Not Setup)' }}</label>
                        <input type="password" name="webhook_secret" placeholder="{{ $razorpayConfig['has_saved_webhook_secret'] ? 'Leave blank to keep saved secret' : 'Razorpay Webhook Secret' }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-12 d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <div class="d-flex gap-3">
                            <div class="form-check">
                                <input type="hidden" name="is_enabled" value="0">
                                <input class="form-check-input" type="checkbox" name="is_enabled" value="1" id="razorpayEnabled" @checked($razorpayConfig['db_enabled'])>
                                <label class="form-check-label small fw-semibold" for="razorpayEnabled">Enable Razorpay Gateway</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="clear_keys" value="1" id="clearRazorpayKeys">
                                <label class="form-check-label small text-danger" for="clearRazorpayKeys">Clear Keys</label>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Save Razorpay Gateway Settings</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Order Ref</th>
                    <th>Company</th>
                    <th>Gateway</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Invoice</th>
                    <th>Refund Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transactions as $txn)
                    @php
                        $refunded = (float) $txn->refunds->sum('refund_amount');
                        $remaining = max(0, round((float) $txn->total_amount - $refunded, 2));
                    @endphp
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $txn->order_reference }}</div>
                            <small class="text-muted">{{ $txn->paid_at?->format('d M Y H:i') }}</small>
                        </td>
                        <td>{{ $txn->company?->name ?: 'Platform' }}</td>
                        <td>{{ strtoupper($txn->gateway) }}</td>
                        <td>{{ $txn->currency }} {{ number_format((float) $txn->total_amount, 2) }}</td>
                        <td><span class="badge bg-{{ $txn->status === 'paid' ? 'success' : 'secondary' }}">{{ ucfirst(str_replace('_', ' ', $txn->status)) }}</span></td>
                        <td>
                            @if($txn->invoice)
                                <a href="{{ route('admin.billing.invoices.pdf', $txn->invoice) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-file-earmark-pdf"></i> {{ $txn->invoice->invoice_number }}
                                </a>
                            @endif
                        </td>
                        <td>
                            @if($remaining > 0)
                                <form action="{{ route('admin.billing.refund', $txn) }}" method="POST" class="d-flex gap-1">
                                    @csrf
                                    <input type="number" step="0.01" max="{{ $remaining }}" min="0.01" name="refund_amount" value="{{ $remaining }}" class="form-control form-control-sm" style="max-width: 100px;">
                                    <input type="text" name="reason" placeholder="Reason" class="form-control form-control-sm" style="max-width: 160px;" required>
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Refund</button>
                                </form>
                            @else
                                <span class="text-muted small">Refunded ({{ number_format($refunded, 2) }})</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No transactions recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $transactions->links() }}</div>
</div>
@endsection
