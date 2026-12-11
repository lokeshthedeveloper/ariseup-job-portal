@extends('company.layouts.app')

@section('title', 'Referral Payouts - ' . config('app.name'))
@section('page-title', 'Commissions & Payouts')

@section('content')
<div class="dashboard-widg-bar d-block">
    <div class="mb-3">
        <a href="{{ route('company.referrals.index') }}" class="btn btn-outline-secondary btn-sm">← Partners Directory</a>
    </div>

    <div class="card mb-4">
        <div class="card-header"><h4 class="mb-0">Earned Commissions</h4></div>
        <div class="card-body table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Partner</th>
                        <th>Candidate & Job</th>
                        <th>Net Commission</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($commissions as $c)
                        <tr>
                            <td>
                                <strong>{{ $c->partner?->fullname }}</strong>
                                <div class="small text-muted">{{ $c->partner?->email }}</div>
                            </td>
                            <td>
                                <strong>{{ $c->referral?->candidate_name }}</strong>
                                <div class="small text-muted">{{ $c->referral?->jobPosting?->title }}</div>
                            </td>
                            <td><strong>{{ $c->currency }} {{ number_format((float)$c->net_amount, 2) }}</strong></td>
                            <td>
                                <span class="badge bg-{{ $c->status === 'paid' ? 'success' : ($c->status === 'approved' ? 'info text-dark' : 'warning text-dark') }}">
                                    {{ ucfirst($c->status) }}
                                </span>
                            </td>
                            <td>
                                @if($c->status === 'pending')
                                    <form action="{{ route('company.referrals.commissions.approve', $c) }}" method="POST" class="d-inline">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-primary">Approve Commission</button>
                                    </form>
                                @elseif($c->status === 'approved')
                                    <form action="{{ route('company.referrals.commissions.pay', $c) }}" method="POST" class="d-flex gap-1">
                                        @csrf
                                        <select name="payout_method" class="form-select form-select-sm" style="width:auto">
                                            <option value="bank_transfer">Bank Transfer</option>
                                            <option value="upi">UPI</option>
                                            <option value="manual">Manual</option>
                                        </select>
                                        <input type="text" name="payout_reference" required placeholder="UTR / Ref #" class="form-control form-control-sm" style="width:140px">
                                        <button type="submit" class="btn btn-sm btn-success">Mark Paid</button>
                                    </form>
                                @else
                                    <span class="text-muted small">{{ ucwords(str_replace('_', ' ', $c->status)) }}</span>
                                @endif
                                @if(!in_array($c->status, ['cancelled', 'clawback_disputed']))
                                    <form action="{{ route('company.referrals.commissions.clawback', $c) }}" method="POST" class="d-flex gap-1 mt-1">
                                        @csrf
                                        <input type="text" name="reason" required placeholder="Early-exit clawback reason" class="form-control form-control-sm" style="width:170px">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Clawback</button>
                                    </form>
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

    <div class="card">
        <div class="card-header"><h4 class="mb-0">Settled Payout History</h4></div>
        <div class="card-body table-responsive">
            <table class="table table-sm align-middle">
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
                            <td>{{ $po->partner?->fullname }}</td>
                            <td><strong>{{ $po->currency }} {{ number_format((float) $po->amount, 2) }}</strong></td>
                            <td>{{ ucwords(str_replace('_', ' ', $po->payout_method)) }}</td>
                            <td><code>{{ $po->payout_reference }}</code></td>
                            <td>{{ $po->paid_at?->format('Y-m-d H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">No settled payouts recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
