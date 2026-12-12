@extends('company.layouts.app')

@section('title', 'Referral Payouts - ' . config('app.name'))
@section('page-title', 'Commissions & Payouts')
@section('page-subtitle', 'Approve milestone commissions, settle partner payouts, and handle early-exit clawbacks.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('company.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('company.referrals.index') }}">Referral Partners</a></li>
    <li class="breadcrumb-item active" aria-current="page">Commissions &amp; Payouts</li>
@endsection

@section('page-actions')
    <a href="{{ route('company.referrals.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="fa-solid fa-arrow-left"></i> Partners Directory
    </a>
    <a href="{{ route('company.referrals.packages') }}" class="btn btn-outline-primary btn-sm">Packages &amp; Assignments</a>
@endsection

@section('content')
<div class="card mb-4">
    <div class="card-header"><h5 class="mb-0">Earned Commissions</h5></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Partner</th>
                        <th>Candidate &amp; Job</th>
                        <th>Net Commission</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($commissions as $c)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $c->partner?->fullname }}</div>
                                <div class="small text-muted">{{ $c->partner?->email }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $c->referral?->candidate_name }}</div>
                                <div class="small text-muted">{{ $c->referral?->jobPosting?->title }}</div>
                            </td>
                            <td class="fw-bold">{{ $c->currency }} {{ number_format((float) $c->net_amount, 2) }}</td>
                            <td>
                                <span class="{{ $c->status === 'paid' ? 'cp-badge-soft-success' : ($c->status === 'approved' ? 'cp-badge-soft-info' : ($c->status === 'clawback_disputed' || $c->status === 'cancelled' ? 'cp-badge-soft-danger' : 'cp-badge-soft-warning')) }}">
                                    {{ ucwords(str_replace('_', ' ', $c->status)) }}
                                </span>
                            </td>
                            <td>
                                @if($c->status === 'pending')
                                    @canFeature('referral_payouts.approve_commissions')
                                        <form action="{{ route('company.referrals.commissions.approve', $c) }}" method="POST" class="d-inline">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-outline-primary">Approve Commission</button>
                                        </form>
                                    @endcanFeature
                                @elseif($c->status === 'approved')
                                    @canFeature('referral_payouts.process_payouts')
                                        <form action="{{ route('company.referrals.commissions.pay', $c) }}" method="POST" class="d-flex flex-wrap gap-1">
                                            @csrf
                                            <select name="payout_method" class="form-select form-select-sm" style="width: auto;">
                                                <option value="bank_transfer">Bank Transfer</option>
                                                <option value="upi">UPI</option>
                                                <option value="manual">Manual</option>
                                            </select>
                                            <input type="text" name="payout_reference" required placeholder="UTR / Ref #" class="form-control form-control-sm" style="width: 140px;">
                                            <button type="submit" class="btn btn-sm btn-success">Mark Paid</button>
                                        </form>
                                    @endcanFeature
                                @else
                                    <span class="text-muted small">{{ ucwords(str_replace('_', ' ', $c->status)) }}</span>
                                @endif

                                @if(!in_array($c->status, ['cancelled', 'clawback_disputed'], true))
                                    @canFeature('referral_payouts.process_payouts')
                                        <form action="{{ route('company.referrals.commissions.clawback', $c) }}" method="POST" class="d-flex gap-1 mt-1">
                                            @csrf
                                            <input type="text" name="reason" required placeholder="Early-exit clawback reason" class="form-control form-control-sm" style="width: 170px;">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Clawback</button>
                                        </form>
                                    @endcanFeature
                                @elseif($c->dispute_reason)
                                    <div class="small text-danger mt-1">{{ $c->dispute_reason }}</div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No commissions earned yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($commissions->hasPages())
        <div class="card-footer bg-white d-flex justify-content-end">{{ $commissions->links() }}</div>
    @endif
</div>

<div class="card">
    <div class="card-header"><h5 class="mb-0">Settled Payout History</h5></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>Partner</th>
                        <th>Amount</th>
                        <th>Method</th>
                        <th>Reference</th>
                        <th>Paid At</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payouts as $po)
                        <tr>
                            <td class="fw-medium">{{ $po->partner?->fullname }}</td>
                            <td class="fw-bold">{{ $po->currency }} {{ number_format((float) $po->amount, 2) }}</td>
                            <td>{{ ucwords(str_replace('_', ' ', $po->payout_method)) }}</td>
                            <td><code>{{ $po->payout_reference }}</code></td>
                            <td class="small text-muted">{{ $po->paid_at?->format('Y-m-d H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No settled payouts recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($payouts->hasPages())
        <div class="card-footer bg-white d-flex justify-content-end">{{ $payouts->links() }}</div>
    @endif
</div>
@endsection
