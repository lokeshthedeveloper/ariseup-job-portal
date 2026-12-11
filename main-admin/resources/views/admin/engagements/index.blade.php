@extends('layouts.admin')

@section('title', 'Recruitment Engagement Models')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="bi bi-briefcase-fill"></i> Recruitment Engagement Models &amp; Limits</h2>
        <p class="text-muted mb-0">Configure global &amp; company defaults across all six hiring models, interview package caps, and cancellation counting rules.</p>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white"><h5 class="mb-0">Configure Model Limits &amp; Rules</h5></div>
    <div class="card-body">
        <form action="{{ route('admin.engagements.configs.save') }}" method="POST" class="row g-2">
            @csrf
            <div class="col-md-3">
                <label class="form-label">Company (Optional Override)</label>
                <select name="company_id" class="form-select form-select-sm">
                    <option value="">Global Default</option>
                    @foreach($companies as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Engagement Model *</label>
                <select name="model_key" class="form-select form-select-sm">
                    @foreach(\App\Models\JobEngagement::MODELS as $mk)
                        <option value="{{ $mk }}">{{ ucwords(str_replace('_', ' ', $mk)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Display Name *</label>
                <input type="text" name="display_name" class="form-control form-control-sm" value="Fixed-Payment Interview Package" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Default Interview Cap</label>
                <input type="number" min="1" name="default_max_interviews" class="form-control form-control-sm" placeholder="10 or 20">
            </div>
            <div class="col-md-3">
                <label class="form-label">Cancelled Interview Rule</label>
                <select name="cancelled_count_rule" class="form-select form-select-sm">
                    <option value="refund_slot">Refund Slot on Cancel</option>
                    <option value="count_anyway">Count Towards Cap Anyway</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Rescheduled Rule</label>
                <select name="rescheduled_count_rule" class="form-select form-select-sm">
                    <option value="count_once">Count Original Once</option>
                    <option value="count_each">Count Each Reschedule</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Default Fixed Fee</label>
                <input type="number" step="0.01" min="0" name="default_fixed_fee" class="form-control form-control-sm" value="0" required>
            </div>
            <div class="col-md-2">
                <label class="form-label">Success Fee %</label>
                <input type="number" step="0.01" min="0" max="100" name="default_success_fee_pct" class="form-control form-control-sm" value="0" required>
            </div>
            <div class="col-md-2">
                <label class="form-label">Guarantee (Days)</label>
                <input type="number" min="0" name="replacement_guarantee_days" class="form-control form-control-sm" value="30" required>
            </div>
            <div class="col-12 mt-2"><button type="submit" class="btn btn-sm btn-primary">Save Model Configuration</button></div>
        </form>
    </div>
    <div class="table-responsive border-top">
        <table class="table table-sm mb-0">
            <thead><tr><th>Scope</th><th>Model</th><th>Interview Cap</th><th>Cancel Rule</th><th>Reschedule Rule</th><th>Fixed Fee</th><th>Success %</th><th>Guarantee</th></tr></thead>
            <tbody>
                @foreach($configs as $cfg)
                    <tr>
                        <td>{{ $cfg->company?->name ?? 'Global Default' }}</td>
                        <td><strong>{{ $cfg->display_name }}</strong> <code>({{ $cfg->model_key }})</code></td>
                        <td>{{ $cfg->default_max_interviews ?? '∞' }}</td>
                        <td>{{ $cfg->cancelled_count_rule }}</td>
                        <td>{{ $cfg->rescheduled_count_rule }}</td>
                        <td>{{ $cfg->default_fixed_fee }}</td>
                        <td>{{ $cfg->default_success_fee_pct }}%</td>
                        <td>{{ $cfg->replacement_guarantee_days }}d</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white"><h5 class="mb-0">Active Platform Job Engagements</h5></div>
    <div class="table-responsive">
        <table class="table table-hover table-sm mb-0">
            <thead><tr><th>Company</th><th>Job</th><th>Model</th><th>Payment</th><th>Hiring Status</th><th>Interviews Used</th><th>Dispute</th></tr></thead>
            <tbody>
                @forelse($engagements as $eng)
                    <tr>
                        <td>{{ $eng->company?->name }}</td>
                        <td>{{ $eng->jobPosting?->title }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $eng->engagement_model }}</span></td>
                        <td><span class="badge bg-{{ $eng->payment_status === 'paid' ? 'success' : 'secondary' }}">{{ $eng->payment_status }}</span></td>
                        <td>{{ $eng->hiring_status }}</td>
                        <td>{{ $eng->interviewLimit ? ($eng->interviewLimit->interviews_used . ' / ' . $eng->interviewLimit->max_interviews) : '—' }}</td>
                        <td>{{ $eng->dispute_status ?? 'None' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-3">No job engagements created yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $engagements->links() }}</div>
</div>
@endsection
