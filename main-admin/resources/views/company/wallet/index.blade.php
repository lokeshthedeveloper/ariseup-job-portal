@extends('company.layouts.app')

@section('title', 'Credit Wallet - ' . config('app.name'))
@section('page-title', 'Company Credit Wallet & Ledger')
@section('page-subtitle', 'Monitor unlock, email, and SMS credits, allocate recruiter allowances, and audit wallet transactions.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('company.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('company.subscription.index') }}">Subscription &amp; Billing</a></li>
    <li class="breadcrumb-item active" aria-current="page">Credit Wallet</li>
@endsection

@section('page-actions')
    <a href="{{ route('company.subscription.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="fa-solid fa-layer-group"></i> View Plans &amp; Invoices
    </a>
@endsection

@section('content')
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="cp-stat-card">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="cp-stat-label">Available Unlock Credits</div>
                    <div class="cp-stat-value text-primary mt-1">{{ number_format((float) $wallet->total_credits, 2) }}</div>
                </div>
                <span class="cp-stat-icon cp-icon-indigo"><i class="fa-solid fa-coins"></i></span>
            </div>
            <div class="small text-muted mt-2">
                Sub: {{ $wallet->subscription_credits }} &middot; Purch: {{ $wallet->purchased_credits }} &middot; Rew: {{ $wallet->reward_credits }} &middot; Promo: {{ $wallet->promotional_credits }}
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="cp-stat-card">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="cp-stat-label">Email Credits</div>
                    <div class="cp-stat-value mt-1">{{ number_format((int) $wallet->email_credits) }}</div>
                </div>
                <span class="cp-stat-icon cp-icon-sky"><i class="fa-regular fa-envelope"></i></span>
            </div>
            <div class="small text-muted mt-2">Dedicated campaign &amp; outreach balance</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="cp-stat-card">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="cp-stat-label">SMS Credits</div>
                    <div class="cp-stat-value mt-1">{{ number_format((int) $wallet->sms_credits) }}</div>
                </div>
                <span class="cp-stat-icon cp-icon-amber"><i class="fa-regular fa-comment-dots"></i></span>
            </div>
            <div class="small text-muted mt-2">Direct SMS notification balance</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="cp-stat-card">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="cp-stat-label">Active Credit Lots</div>
                    <div class="cp-stat-value text-success mt-1">{{ $activeLots->count() }}</div>
                </div>
                <span class="cp-stat-icon cp-icon-emerald"><i class="fa-solid fa-shield-halved"></i></span>
            </div>
            <div class="small text-muted mt-2">Oldest expiry tracked automatically</div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header"><h5 class="mb-0">Top-Up Company Credits</h5></div>
            <div class="card-body">
                <form action="{{ route('company.wallet.topup') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-md-6">
                        <label class="form-label">Credit Unit</label>
                        <select name="credit_unit" class="form-select form-select-sm">
                            <option value="resume">Resume Unlock Credits</option>
                            <option value="email">Email Credits</option>
                            <option value="sms">SMS Credits</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Amount <span class="text-danger">*</span></label>
                        <input type="number" min="1" step="1" name="amount" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-12">
                        <input type="text" name="notes" class="form-control form-control-sm" placeholder="Purchase reference or note">
                    </div>
                    <div class="col-12 mt-2">
                        <button type="submit" class="btn btn-sm btn-primary">Add Purchased Credits</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @canFeature('tenant_subscriptions.manage_packages')
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="mb-0">Allocate Credits to Recruiter / Team Member</h5>
                <small class="text-muted">Company-funded allocations stay separated from individual purchased top-ups.</small>
            </div>
            <div class="card-body">
                <form action="{{ route('company.wallet.allocate') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-md-5">
                        <label class="form-label">Recruiter / Staff <span class="text-danger">*</span></label>
                        <select name="recipient_key" class="form-select form-select-sm" required>
                            <option value="">Select Member...</option>
                            @foreach($employers as $emp)
                                <option value="employer:{{ $emp->id }}">{{ $emp->fullname }} ({{ $emp->email }})</option>
                            @endforeach
                            @foreach($staff as $st)
                                <option value="staff:{{ $st->id }}">Staff: {{ $st->name }} ({{ $st->email }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Unit</label>
                        <select name="credit_unit" class="form-select form-select-sm">
                            <option value="resume">Resume</option>
                            <option value="email">Email</option>
                            <option value="sms">SMS</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Amount <span class="text-danger">*</span></label>
                        <input type="number" min="1" name="amount" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Expiry (d)</label>
                        <input type="number" min="1" name="expires_days" class="form-control form-control-sm" placeholder="&infin;">
                    </div>
                    <div class="col-12">
                        <input type="text" name="notes" class="form-control form-control-sm" placeholder="Allocation note">
                    </div>
                    <div class="col-12 mt-2">
                        <button type="submit" class="btn btn-sm btn-dark">Allocate from Company Wallet</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endcanFeature
</div>

@if($recruiterWallets->isNotEmpty())
<div class="card mb-4">
    <div class="card-header"><h5 class="mb-0">Recruiter &amp; Team Wallets</h5></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>Owner</th>
                        <th>Allocated (Company)</th>
                        <th>Self Purchased</th>
                        <th>Total Resume</th>
                        <th>Email</th>
                        <th>SMS</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recruiterWallets as $rw)
                        <tr>
                            <td class="fw-medium">{{ $rw->owner?->fullname ?? $rw->owner?->name ?? 'User #' . $rw->owner_id }}</td>
                            <td>{{ $rw->allocated_credits }}</td>
                            <td>{{ $rw->purchased_credits }}</td>
                            <td class="fw-bold">{{ $rw->total_credits }}</td>
                            <td>{{ $rw->email_credits }}</td>
                            <td>{{ $rw->sms_credits }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif

<div class="card">
    <div class="card-header"><h5 class="mb-0">Credit Transaction Ledger</h5></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Type</th>
                        <th>Unit / Bucket</th>
                        <th>+ Added</th>
                        <th>- Deducted</th>
                        <th>Prev</th>
                        <th>New</th>
                        <th>Expiry</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $txn)
                        <tr>
                            <td><code>{{ $txn->reference }}</code></td>
                            <td>{{ str_replace('_', ' ', ucfirst($txn->transaction_type)) }}</td>
                            <td>{{ $txn->credit_unit }} / <span class="badge bg-light text-dark border">{{ $txn->bucket }}</span></td>
                            <td class="text-success fw-semibold">{{ (float) $txn->credits_added > 0 ? '+' . $txn->credits_added : '—' }}</td>
                            <td class="text-danger fw-semibold">{{ (float) $txn->credits_deducted > 0 ? '-' . $txn->credits_deducted : '—' }}</td>
                            <td>{{ $txn->previous_balance }}</td>
                            <td class="fw-bold">{{ $txn->new_balance }}</td>
                            <td class="small">{{ $txn->expires_at?->format('d M Y') ?? '—' }}</td>
                            <td class="small text-muted">{{ $txn->created_at?->format('d M Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-4">No credit transactions recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($transactions->hasPages())
        <div class="card-footer bg-white d-flex justify-content-end">{{ $transactions->links() }}</div>
    @endif
</div>

@if(isset($crossCompanyRewards) && $crossCompanyRewards->isNotEmpty())
<div class="card mt-4">
    <div class="card-header"><h5 class="mb-0">Cross-Company Talent Network Rewards Earned</h5></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>Candidate</th>
                        <th>Unlocked By</th>
                        <th>Reward Credits</th>
                        <th>Platform Share</th>
                        <th>Status</th>
                        <th>Expires</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($crossCompanyRewards as $rw)
                        <tr>
                            <td>{{ $rw->employee?->fullname ?? '#' . $rw->employee_id }}</td>
                            <td>{{ $rw->unlockingCompany?->name ?? 'Partner' }}</td>
                            <td class="text-success fw-bold">+{{ $rw->source_reward_credits }}</td>
                            <td>{{ $rw->platform_share_credits }}</td>
                            <td><span class="{{ $rw->status === 'credited' ? 'cp-badge-soft-success' : 'cp-badge-soft-warning' }}">{{ ucfirst($rw->status) }}</span></td>
                            <td class="small">{{ $rw->expires_at?->format('d M Y') ?? 'Never' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif
@endsection
