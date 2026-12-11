@extends('company.layouts.app')

@section('title', 'Referral Packages - ' . config('app.name'))
@section('page-title', 'Referral Packages & Job Assignments')

@section('content')
<div class="dashboard-widg-bar d-block">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <a href="{{ route('company.referrals.index') }}" class="btn btn-outline-secondary btn-sm">← Partners Directory</a>
        <a href="{{ route('company.referrals.payouts') }}" class="btn btn-primary btn-sm">Commissions & Payouts</a>
    </div>

    <div class="row g-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header"><h5 class="mb-0">Create Commission Package</h5></div>
                <div class="card-body">
                    <form action="{{ route('company.referrals.packages.store') }}" method="POST" class="row g-2">
                        @csrf
                        <div class="col-12">
                            <input type="text" name="name" required placeholder="Package Name (e.g. Tech Hire Standard)" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-6">
                            <select name="commission_model" class="form-select form-select-sm">
                                <option value="fixed_per_hire">Fixed Per Hire</option>
                                <option value="salary_percentage">% of Offered Salary</option>
                                <option value="milestone">Milestone Bonus</option>
                                <option value="joining_bonus">Joining Bonus</option>
                                <option value="tier_based">Tier Based</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <input type="number" step="0.01" name="commission_value" required placeholder="Rate / Amount" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-3">
                            <input type="text" name="currency" value="INR" maxlength="5" required class="form-control form-control-sm">
                        </div>
                        <div class="col-md-8">
                            <select name="payout_trigger_stage" class="form-select form-select-sm">
                                <option value="joined">Trigger: Candidate Joined</option>
                                <option value="offer_accepted">Trigger: Offer Accepted</option>
                                <option value="probation_completed">Trigger: Probation Completed</option>
                            </select>
                        </div>
                        <div class="col-md-4 d-grid">
                            <button type="submit" class="btn btn-primary btn-sm">Save Package</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-header"><h5 class="mb-0">Assign Package to Job Opening</h5></div>
                <div class="card-body">
                    <form action="{{ route('company.referrals.assign') }}" method="POST" class="row g-2">
                        @csrf
                        <div class="col-12">
                            <select name="job_posting_id" required class="form-select form-select-sm">
                                <option value="">Select Active Job...</option>
                                @foreach($jobs as $j)
                                    <option value="{{ $j->id }}">{{ $j->title }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <select name="referral_package_id" required class="form-select form-select-sm">
                                <option value="">Select Package...</option>
                                @foreach($packages as $pkg)
                                    <option value="{{ $pkg->id }}">{{ $pkg->name }} ({{ $pkg->currency }} {{ $pkg->commission_value }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <select name="referral_partner_id" class="form-select form-select-sm">
                                <option value="">All Approved Partners</option>
                                @foreach($partners as $p)
                                    <option value="{{ $p->id }}">{{ $p->fullname }} ({{ $p->referral_code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <input type="number" step="0.01" name="custom_commission_value" placeholder="Custom Rate Override (optional)" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-6 d-grid">
                            <button type="submit" class="btn btn-success btn-sm">Assign Job</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-header"><h5 class="mb-0">Launch Funded Referral Campaign</h5></div>
        <div class="card-body">
            <form action="{{ route('company.referrals.campaigns.store') }}" method="POST" class="row g-2 align-items-end">
                @csrf
                <div class="col-md-3">
                    <label class="form-label small mb-1">Active Job</label>
                    <select name="job_posting_id" required class="form-select form-select-sm">
                        <option value="">Select Job Opening...</option>
                        @foreach($jobs as $j)
                            <option value="{{ $j->id }}">{{ $j->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Campaign Title</label>
                    <input type="text" name="title" placeholder="Optional campaign title" class="form-control form-control-sm">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Total Budget</label>
                    <input type="number" step="0.01" min="1" name="total_budget" required placeholder="50000" class="form-control form-control-sm">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Reward / Hire</label>
                    <input type="number" step="0.01" min="1" name="reward_amount" required placeholder="5000" class="form-control form-control-sm">
                </div>
                <div class="col-md-1">
                    <label class="form-label small mb-1">Currency</label>
                    <input type="text" name="currency" value="INR" maxlength="5" required class="form-control form-control-sm">
                </div>
                <div class="col-md-1">
                    <label class="form-label small mb-1">Window (d)</label>
                    <input type="number" name="attribution_window_days" value="90" min="1" max="365" class="form-control form-control-sm">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Clawback Days</label>
                    <input type="number" name="early_exit_clawback_days" value="30" min="0" max="365" class="form-control form-control-sm">
                </div>
                <div class="col-md-2 form-check ms-2 pb-1">
                    <input class="form-check-input" type="checkbox" name="require_kyc" value="1" id="reqKyc" checked>
                    <label class="form-check-label small" for="reqKyc">Require Verified KYC</label>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-primary btn-sm">Launch Funded Campaign</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-header"><h5 class="mb-0">Funded Referral Campaigns ({{ $campaigns->count() }})</h5></div>
        <div class="card-body table-responsive">
            <table class="table table-sm align-middle">
                <thead>
                    <tr>
                        <th>Campaign & Job</th>
                        <th>Reward / Hire</th>
                        <th>Budget Balance</th>
                        <th>Window / Clawback</th>
                        <th>Partners / Referrals</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($campaigns as $camp)
                        <tr>
                            <td>
                                <strong>{{ $camp->title }}</strong>
                                <div class="small text-muted">{{ $camp->jobPosting?->title }}</div>
                            </td>
                            <td>{{ $camp->currency }} {{ number_format((float) $camp->reward_amount, 2) }}</td>
                            <td class="small">
                                Remaining: <strong>{{ $camp->currency }} {{ number_format((float) ($camp->budget?->remaining_balance ?? 0), 2) }}</strong>
                                <div class="text-muted">Total {{ number_format((float) ($camp->budget?->total_budget ?? 0), 2) }} • Reserved {{ number_format((float) ($camp->budget?->reserved_amount ?? 0), 2) }}</div>
                            </td>
                            <td class="small">{{ $camp->attribution_window_days }}d attrib / {{ $camp->early_exit_clawback_days }}d clawback</td>
                            <td class="small">{{ $camp->acceptances_count }} accepted / {{ $camp->referrals_count }} referred</td>
                            <td><span class="badge bg-{{ $camp->status === 'active' ? 'success' : 'secondary' }}">{{ ucfirst($camp->status) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-muted text-center py-3">No funded referral campaigns launched yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-header"><h5 class="mb-0">Submitted Referrals — Attribution & Withdrawal</h5></div>
        <div class="card-body table-responsive">
            <table class="table table-sm align-middle">
                <thead>
                    <tr>
                        <th>Candidate</th>
                        <th>Partner</th>
                        <th>Job</th>
                        <th>Stage</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentReferrals as $ref)
                        <tr>
                            <td>
                                <strong>{{ $ref->candidate_name }}</strong>
                                <div class="small text-muted">{{ $ref->candidate_email }}</div>
                            </td>
                            <td>{{ $ref->partner?->fullname }}</td>
                            <td>{{ $ref->jobPosting?->title }}</td>
                            <td><span class="badge bg-info text-dark">{{ ucwords(str_replace('_', ' ', $ref->journey_stage)) }}</span></td>
                            <td>
                                @if(!$ref->withdrawn_at)
                                    <div class="d-flex flex-wrap gap-1">
                                        <form action="{{ route('company.referrals.withdraw', $ref) }}" method="POST" class="d-flex gap-1">
                                            @csrf
                                            <input type="text" name="reason" required placeholder="Withdrawal reason" class="form-control form-control-sm" style="width:150px">
                                            <button type="submit" class="btn btn-outline-warning btn-sm">Withdraw</button>
                                        </form>
                                        @if($partners->count() > 1)
                                            <form action="{{ route('company.referrals.reassign', $ref) }}" method="POST" class="d-flex gap-1">
                                                @csrf
                                                <select name="new_partner_id" required class="form-select form-select-sm" style="width:130px">
                                                    @foreach($partners as $p)
                                                        <option value="{{ $p->id }}">{{ $p->fullname }}</option>
                                                    @endforeach
                                                </select>
                                                <input type="text" name="reason" required placeholder="Audit reason" class="form-control form-control-sm" style="width:120px">
                                                <button type="submit" class="btn btn-outline-secondary btn-sm">Reassign</button>
                                            </form>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-muted small">Withdrawn: {{ $ref->withdrawal_reason }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-muted text-center py-3">No referrals submitted yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-header"><h5 class="mb-0">Active Commission Packages & Assignments</h5></div>
        <div class="card-body table-responsive">
            <table class="table table-sm align-middle">
                <thead>
                    <tr>
                        <th>Package</th>
                        <th>Model</th>
                        <th>Commission Value</th>
                        <th>Trigger Stage</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($packages as $pkg)
                        <tr>
                            <td><strong>{{ $pkg->name }}</strong></td>
                            <td>{{ ucwords(str_replace('_', ' ', $pkg->commission_model)) }}</td>
                            <td>{{ $pkg->currency }} {{ $pkg->commission_value }}</td>
                            <td>{{ ucwords(str_replace('_', ' ', $pkg->payout_trigger_stage)) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-muted text-center py-3">No packages created yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
