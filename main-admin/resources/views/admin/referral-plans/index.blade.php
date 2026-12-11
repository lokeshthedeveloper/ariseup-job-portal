@extends('layouts.admin')

@section('title', 'Referral Partner Plans')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="bi bi-share-fill"></i> Referral Partner Subscription Plans &amp; Campaigns</h2>
        <p class="text-muted mb-0">Manage paid subscription tiers for referral partners and monitor active company campaigns.</p>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white"><h5 class="mb-0">Create Referral Partner Plan</h5></div>
    <div class="card-body">
        <form action="{{ route('admin.referral-plans.store') }}" method="POST" class="row g-2">
            @csrf
            <div class="col-md-3"><input type="text" name="name" class="form-control form-control-sm" placeholder="Plan Name *" required></div>
            <div class="col-md-2"><input type="number" step="0.01" name="price_monthly" class="form-control form-control-sm" placeholder="Monthly Price" value="499" required></div>
            <div class="col-md-2"><input type="number" step="0.01" name="price_yearly" class="form-control form-control-sm" placeholder="Yearly Price" value="4999" required></div>
            <div class="col-md-1"><input type="text" name="currency" class="form-control form-control-sm" value="INR" required></div>
            <div class="col-md-2"><input type="number" min="1" name="duration_days" class="form-control form-control-sm" placeholder="Duration Days" value="30" required></div>
            <div class="col-md-2"><input type="number" min="1" name="max_active_referral_jobs" class="form-control form-control-sm" placeholder="Max Jobs"></div>
            <div class="col-md-2"><input type="number" min="1" name="max_referral_submissions" class="form-control form-control-sm" placeholder="Max Submissions"></div>
            <div class="col-md-2"><input type="number" step="0.01" min="0" name="bonus_commission_pct" class="form-control form-control-sm" placeholder="Bonus %"></div>
            <div class="col-md-6"><input type="text" name="description" class="form-control form-control-sm" placeholder="Plan features summary"></div>
            <div class="col-md-2"><button type="submit" class="btn btn-sm btn-primary w-100">Create Plan</button></div>
        </form>
    </div>
    <div class="table-responsive border-top">
        <table class="table table-sm mb-0">
            <thead><tr><th>Plan</th><th>Monthly / Yearly</th><th>Max Jobs</th><th>Max Submissions</th><th>Bonus %</th><th>Partners</th><th></th></tr></thead>
            <tbody>
                @foreach($plans as $p)
                    <tr>
                        <td><strong>{{ $p->name }}</strong></td>
                        <td>{{ $p->currency }} {{ $p->price_monthly }} / {{ $p->price_yearly }} ({{ $p->duration_days }}d)</td>
                        <td>{{ $p->max_active_referral_jobs ?? 'Unlimited' }}</td>
                        <td>{{ $p->max_referral_submissions ?? 'Unlimited' }}</td>
                        <td>{{ $p->bonus_commission_pct }}%</td>
                        <td>{{ $p->partners_count }}</td>
                        <td>
                            <form action="{{ route('admin.referral-plans.destroy', $p) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-xs btn-outline-danger py-0 px-2">Delete</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white"><h5 class="mb-0">Company Referral Campaigns</h5></div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead><tr><th>Company</th><th>Campaign &amp; Job</th><th>Reward</th><th>Budget Remaining</th><th>Attribution Window</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($campaigns as $c)
                    <tr>
                        <td>{{ $c->company?->name }}</td>
                        <td><strong>{{ $c->title }}</strong> <span class="text-muted">({{ $c->jobPosting?->title }})</span></td>
                        <td>{{ $c->currency }} {{ $c->reward_amount }}</td>
                        <td>{{ $c->budget ? ($c->budget->currency . ' ' . $c->budget->remaining_balance) : 'Open' }}</td>
                        <td>{{ $c->attribution_window_days }} days</td>
                        <td><span class="badge bg-success">{{ ucfirst($c->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-3">No referral campaigns launched yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $campaigns->links() }}</div>
</div>
@endsection
