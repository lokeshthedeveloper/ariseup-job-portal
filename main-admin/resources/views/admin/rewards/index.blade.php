@extends('layouts.admin')

@section('title', 'Talent Network Rewards')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="bi bi-gift"></i> Cross-Company Talent Network Rewards</h2>
        <p class="text-muted mb-0">Configure source-company reward splits, platform share, monthly caps, and candidate exceptions.</p>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="card card-body shadow-sm"><small class="text-muted">Total Consumer Credits Charged</small><div class="fs-4 fw-bold">{{ $totals['consumer_charged_total'] }}</div></div></div>
    <div class="col-md-4"><div class="card card-body shadow-sm"><small class="text-muted">Source Company Rewards Issued</small><div class="fs-4 fw-bold text-success">{{ $totals['credited_total'] }}</div></div></div>
    <div class="col-md-4"><div class="card card-body shadow-sm"><small class="text-muted">Platform Share Retained</small><div class="fs-4 fw-bold text-primary">{{ $totals['platform_share_total'] }}</div></div></div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white"><h5 class="mb-0">Add / Override Reward Rule</h5></div>
    <div class="card-body">
        <form action="{{ route('admin.rewards.rules.store') }}" method="POST" class="row g-2">
            @csrf
            <div class="col-md-3">
                <label class="form-label">Action</label>
                <select name="action_key" class="form-select form-select-sm">
                    <option value="cross_company_unlock">cross_company_unlock</option>
                    <option value="resume_download">resume_download</option>
                    <option value="view_contact">view_contact</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Source Company (Optional Override)</label>
                <select name="company_id" class="form-select form-select-sm">
                    <option value="">Global Default</option>
                    @foreach($companies as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Candidate Exception ID</label>
                <input type="number" name="employee_id" class="form-control form-control-sm" placeholder="Optional ID">
            </div>
            <div class="col-md-2">
                <label class="form-label">Charge Consumer *</label>
                <input type="number" step="0.01" min="0" name="charge_credits" class="form-control form-control-sm" value="2" required>
            </div>
            <div class="col-md-2">
                <label class="form-label">Source Reward *</label>
                <input type="number" step="0.01" min="0" name="source_reward_credits" class="form-control form-control-sm" value="1" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Platform Share</label>
                <input type="number" step="0.01" min="0" name="platform_share_credits" class="form-control form-control-sm" placeholder="Auto (Charge - Reward)">
            </div>
            <div class="col-md-3">
                <label class="form-label">Monthly Reward Cap</label>
                <input type="number" step="0.01" min="0" name="monthly_reward_cap" class="form-control form-control-sm" placeholder="Unlimited">
            </div>
            <div class="col-md-3">
                <label class="form-label">Reward Expiry (Days)</label>
                <input type="number" min="1" name="reward_expiry_days" class="form-control form-control-sm" placeholder="Never">
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" class="btn btn-sm btn-primary w-100">Save Reward Rule</button>
            </div>
        </form>
    </div>
    <div class="table-responsive border-top">
        <table class="table table-sm mb-0">
            <thead><tr><th>Scope</th><th>Action</th><th>Charge</th><th>Source Reward</th><th>Platform Share</th><th>Monthly Cap</th><th>Expiry</th><th></th></tr></thead>
            <tbody>
                @foreach($rules as $r)
                    <tr>
                        <td>
                            @if($r->employee_id)
                                Candidate #{{ $r->employee_id }} {{ $r->company ? "({$r->company->name})" : '' }}
                            @elseif($r->company)
                                Company: {{ $r->company->name }}
                            @else
                                <strong>Global Default</strong>
                            @endif
                        </td>
                        <td><code>{{ $r->action_key }}</code></td>
                        <td>{{ $r->charge_credits }}</td>
                        <td class="text-success fw-semibold">{{ $r->source_reward_credits }}</td>
                        <td>{{ $r->platform_share_credits }}</td>
                        <td>{{ $r->monthly_reward_cap ?? 'Unlimited' }}</td>
                        <td>{{ $r->reward_expiry_days ? $r->reward_expiry_days . 'd' : 'Never' }}</td>
                        <td>
                            <form action="{{ route('admin.rewards.rules.destroy', $r) }}" method="POST">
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
    <div class="card-header bg-white"><h5 class="mb-0">Cross-Company Reward Ledger</h5></div>
    <div class="table-responsive">
        <table class="table table-hover table-sm mb-0">
            <thead><tr><th>Source Company</th><th>Unlocked By</th><th>Candidate</th><th>Consumer Charged</th><th>Reward Issued</th><th>Platform Share</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
                @forelse($rewards as $rw)
                    <tr>
                        <td class="fw-semibold">{{ $rw->company?->name }}</td>
                        <td>{{ $rw->unlockingCompany?->name }}</td>
                        <td>{{ $rw->employee?->fullname ?? '#' . $rw->employee_id }}</td>
                        <td>{{ $rw->credits_charged_consumer }}</td>
                        <td class="text-success fw-bold">+{{ $rw->source_reward_credits }}</td>
                        <td>{{ $rw->platform_share_credits }}</td>
                        <td><span class="badge bg-{{ $rw->status === 'credited' ? 'success' : 'warning text-dark' }}">{{ ucfirst($rw->status) }}</span></td>
                        <td>{{ $rw->created_at?->format('d M Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-3">No cross-company rewards recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $rewards->links() }}</div>
</div>
@endsection
