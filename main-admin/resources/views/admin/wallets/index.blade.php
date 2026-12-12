@extends('layouts.admin')

@section('title', 'Wallets & Credit Rules')
@section('page-title', 'Wallets, Credit Rules & Ledger')
@section('page-subtitle', 'Configure global or company-specific operation costs, expiry/rollover policies, and adjust company wallets.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Wallets &amp; Credit Rules</li>
@endsection

@section('content')

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white"><h5 class="mb-0">Configure Credit Rule (Global or Company Override)</h5></div>
            <div class="card-body">
                <form action="{{ route('admin.wallets.rules.save') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-md-6">
                        <label class="form-label">Scope</label>
                        <select name="company_id" class="form-select form-select-sm">
                            <option value="">Global Default Rule</option>
                            @foreach($companies as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Operation Key *</label>
                        <select name="operation_key" class="form-select form-select-sm">
                            <option value="resume_unlock">resume_unlock</option>
                            <option value="cross_company_unlock">cross_company_unlock</option>
                            <option value="view_email">view_email</option>
                            <option value="view_mobile">view_mobile</option>
                            <option value="download_resume">download_resume</option>
                            <option value="email_send">email_send</option>
                            <option value="sms_send">sms_send</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Unit</label>
                        <select name="credit_unit" class="form-select form-select-sm">
                            <option value="resume">Resume</option>
                            <option value="email">Email</option>
                            <option value="sms">SMS</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Credit Cost</label>
                        <input type="number" step="0.01" min="0" name="credit_cost" class="form-control form-control-sm" value="1" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Unlock Scope</label>
                        <select name="unlock_scope" class="form-select form-select-sm">
                            <option value="company">Per Company</option>
                            <option value="recruiter">Per Recruiter</option>
                            <option value="job">Per Job</option>
                        </select>
                    </div>
                    <div class="col-12 mt-2">
                        <button type="submit" class="btn btn-sm btn-primary">Save Credit Rule</button>
                    </div>
                </form>

                <hr>
                <table class="table table-sm mb-0">
                    <thead><tr><th>Scope</th><th>Operation</th><th>Unit</th><th>Cost</th><th>Uniqueness</th></tr></thead>
                    <tbody>
                        @foreach($rules as $r)
                            <tr>
                                <td>{{ $r->company?->name ?? 'Global' }}</td>
                                <td><code>{{ $r->operation_key }}</code></td>
                                <td>{{ $r->credit_unit }}</td>
                                <td class="fw-semibold">{{ $r->credit_cost }}</td>
                                <td>{{ $r->unlock_scope }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white"><h5 class="mb-0">Credit Policy &amp; Expiry Defaults</h5></div>
            <div class="card-body">
                <form action="{{ route('admin.wallets.policies.save') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-md-6">
                        <label class="form-label">Scope</label>
                        <select name="company_id" class="form-select form-select-sm">
                            <option value="">Global Policy</option>
                            @foreach($companies as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Unlock Uniqueness</label>
                        <select name="unlock_uniqueness_scope" class="form-select form-select-sm">
                            <option value="company" {{ $globalPolicy->unlock_uniqueness_scope === 'company' ? 'selected' : '' }}>Once per Company per Candidate</option>
                            <option value="recruiter" {{ $globalPolicy->unlock_uniqueness_scope === 'recruiter' ? 'selected' : '' }}>Once per Recruiter per Candidate</option>
                            <option value="job" {{ $globalPolicy->unlock_uniqueness_scope === 'job' ? 'selected' : '' }}>Once per Candidate per Job</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Default Expiry (Days)</label>
                        <input type="number" name="default_credit_expiry_days" class="form-control form-control-sm" value="{{ $globalPolicy->default_credit_expiry_days }}" placeholder="None">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Max Rollover Credits</label>
                        <input type="number" name="max_rollover_credits" class="form-control form-control-sm" value="{{ $globalPolicy->max_rollover_credits }}">
                    </div>
                    <div class="col-12 d-flex gap-3 pt-1">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" name="allow_rollover" value="1" id="ar" {{ $globalPolicy->allow_rollover ? 'checked' : '' }}>
                            <label class="form-check-label" for="ar">Allow Rollover</label>
                        </div>
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" name="charge_subsequent_views" value="1" id="csv" {{ $globalPolicy->charge_subsequent_views ? 'checked' : '' }}>
                            <label class="form-check-label" for="csv">Charge Repeated Contact Views</label>
                        </div>
                    </div>
                    <div class="col-12 mt-2"><button type="submit" class="btn btn-sm btn-primary">Save Policy</button></div>
                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-white"><h5 class="mb-0">Manual Credit Adjustment / Promo Grant</h5></div>
            <div class="card-body">
                <form action="{{ route('admin.wallets.adjust') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-md-6">
                        <label class="form-label">Company *</label>
                        <select name="company_id" class="form-select form-select-sm" required>
                            @foreach($companies as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Action</label>
                        <select name="direction" class="form-select form-select-sm">
                            <option value="credit">Credit (+)</option>
                            <option value="debit">Debit (-)</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Amount *</label>
                        <input type="number" step="0.01" min="0.01" name="amount" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Unit</label>
                        <select name="credit_unit" class="form-select form-select-sm">
                            <option value="resume">Resume</option>
                            <option value="email">Email</option>
                            <option value="sms">SMS</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Bucket</label>
                        <select name="bucket" class="form-select form-select-sm">
                            <option value="promotional">Promotional</option>
                            <option value="purchased">Purchased</option>
                            <option value="subscription">Subscription</option>
                            <option value="reward">Reward</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Expiry (Days)</label>
                        <input type="number" name="expires_days" class="form-control form-control-sm" placeholder="Never">
                    </div>
                    <div class="col-12">
                        <input type="text" name="description" class="form-control form-control-sm" placeholder="Audit reason / notes">
                    </div>
                    <div class="col-12 mt-2"><button type="submit" class="btn btn-sm btn-dark">Apply Adjustment</button></div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white"><h5 class="mb-0">Company Wallets</h5></div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Company</th><th>Subscription</th><th>Purchased</th><th>Reward</th><th>Promo</th><th>Total Resume</th><th>Email</th><th>SMS</th></tr></thead>
            <tbody>
                @forelse($wallets as $w)
                    <tr>
                        <td class="fw-semibold">{{ $w->company?->name ?? 'N/A' }}</td>
                        <td>{{ $w->subscription_credits }}</td>
                        <td>{{ $w->purchased_credits }}</td>
                        <td>{{ $w->reward_credits }}</td>
                        <td>{{ $w->promotional_credits }}</td>
                        <td class="fw-bold">{{ $w->total_credits }}</td>
                        <td>{{ $w->email_credits }}</td>
                        <td>{{ $w->sms_credits }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-3">No company wallets created yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $wallets->links() }}</div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white"><h5 class="mb-0">Recent Platform Credit Ledger</h5></div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead><tr><th>Ref</th><th>Company</th><th>Type</th><th>Unit</th><th>Added</th><th>Deducted</th><th>Prev</th><th>New</th><th>Date</th></tr></thead>
            <tbody>
                @foreach($recentTransactions as $t)
                    <tr>
                        <td><code>{{ $t->reference }}</code></td>
                        <td>{{ $t->company?->name }}</td>
                        <td>{{ $t->transaction_type }}</td>
                        <td>{{ $t->credit_unit }} ({{ $t->bucket }})</td>
                        <td class="text-success">+{{ $t->credits_added }}</td>
                        <td class="text-danger">-{{ $t->credits_deducted }}</td>
                        <td>{{ $t->previous_balance }}</td>
                        <td class="fw-semibold">{{ $t->new_balance }}</td>
                        <td>{{ $t->created_at?->format('d M H:i') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
