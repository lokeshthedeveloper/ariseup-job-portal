@extends('layouts.admin')

@section('title', $plan ? 'Edit Plan' : 'Create Plan')

@section('content')
<div class="mb-4">
    <a href="{{ route('admin.plans.index') }}" class="text-decoration-none"><i class="bi bi-arrow-left"></i> Back to Plans</a>
    <h2 class="mt-2">{{ $plan ? 'Edit Subscription Plan: ' . $plan->name : 'Create Subscription Plan' }}</h2>
</div>

<form action="{{ $plan ? route('admin.plans.update', $plan) : route('admin.plans.store') }}" method="POST">
    @csrf
    @if($plan)
        @method('PUT')
    @endif

    <div class="card shadow-sm mb-4">
        <div class="card-body row g-3">
            <div class="col-md-4">
                <label class="form-label">Plan Name *</label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $plan?->name) }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Tier *</label>
                <select name="tier" class="form-select">
                    @foreach(\App\Models\SubscriptionPlan::TIERS as $tier)
                        <option value="{{ $tier }}" {{ old('tier', $plan?->tier) === $tier ? 'selected' : '' }}>{{ ucfirst($tier) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Target Role *</label>
                <select name="target_role" class="form-select">
                    @foreach(\App\Models\SubscriptionPlan::TARGET_ROLES as $role)
                        <option value="{{ $role }}" {{ old('target_role', $plan?->target_role ?? 'company') === $role ? 'selected' : '' }}>{{ ucfirst($role) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Billing Interval</label>
                <select name="billing_interval" class="form-select">
                    @foreach(\App\Models\SubscriptionPlan::INTERVALS as $interval)
                        <option value="{{ $interval }}" {{ old('billing_interval', $plan?->billing_interval ?? 'monthly') === $interval ? 'selected' : '' }}>{{ ucfirst($interval) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Custom Duration (Days)</label>
                <input type="number" name="custom_duration_days" class="form-control" placeholder="e.g. 45" value="{{ old('custom_duration_days', $plan?->custom_duration_days) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">Monthly Price *</label>
                <input type="number" step="0.01" name="price_monthly" class="form-control" value="{{ old('price_monthly', $plan?->price_monthly ?? 0) }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Quarterly Price</label>
                <input type="number" step="0.01" name="price_quarterly" class="form-control" value="{{ old('price_quarterly', $plan?->price_quarterly ?? 0) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">Yearly Price *</label>
                <input type="number" step="0.01" name="price_yearly" class="form-control" value="{{ old('price_yearly', $plan?->price_yearly ?? 0) }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Currency</label>
                <input type="text" name="currency" class="form-control" value="{{ old('currency', $plan?->currency ?? 'INR') }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Support Level</label>
                <input type="text" name="support_level" class="form-control" value="{{ old('support_level', $plan?->support_level ?? 'standard') }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Sort Order</label>
                <input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', $plan?->sort_order ?? 10) }}">
            </div>

            <div class="col-12 pt-2"><h6 class="text-uppercase text-muted small mb-0">Stripe Price &amp; Product References</h6></div>
            <div class="col-md-3">
                <label class="form-label">Stripe Product ID</label>
                <input type="text" name="stripe_product_id" class="form-control" placeholder="prod_..." value="{{ old('stripe_product_id', $plan?->stripe_product_id) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">Stripe Monthly Price ID</label>
                <input type="text" name="stripe_price_monthly_id" class="form-control" placeholder="price_..." value="{{ old('stripe_price_monthly_id', $plan?->stripe_price_monthly_id) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">Stripe Quarterly Price ID</label>
                <input type="text" name="stripe_price_quarterly_id" class="form-control" placeholder="price_..." value="{{ old('stripe_price_quarterly_id', $plan?->stripe_price_quarterly_id) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">Stripe Yearly Price ID</label>
                <input type="text" name="stripe_price_yearly_id" class="form-control" placeholder="price_..." value="{{ old('stripe_price_yearly_id', $plan?->stripe_price_yearly_id) }}">
            </div>

            <div class="col-12 pt-2"><h6 class="text-uppercase text-muted small mb-0">Quotas &amp; Credits</h6></div>
            <div class="col-md-2">
                <label class="form-label">Max Job Posts</label>
                <input type="number" name="max_job_posts" class="form-control" placeholder="Unlimited" value="{{ old('max_job_posts', $plan?->max_job_posts) }}">
            </div>
            <div class="col-md-2">
                <label class="form-label">Max Employers</label>
                <input type="number" name="max_employers" class="form-control" placeholder="Unlimited" value="{{ old('max_employers', $plan?->max_employers) }}">
            </div>
            <div class="col-md-2">
                <label class="form-label">Max Sub-Recruiters</label>
                <input type="number" name="max_sub_recruiters" class="form-control" placeholder="Unlimited" value="{{ old('max_sub_recruiters', $plan?->max_sub_recruiters) }}">
            </div>
            <div class="col-md-2">
                <label class="form-label">Max Staff / Sub-Admins</label>
                <input type="number" name="max_staff_accounts" class="form-control" placeholder="Unlimited" value="{{ old('max_staff_accounts', $plan?->max_staff_accounts) }}">
            </div>
            <div class="col-md-2">
                <label class="form-label">Approved Candidates</label>
                <input type="number" name="max_approved_candidates" class="form-control" placeholder="Unlimited" value="{{ old('max_approved_candidates', $plan?->max_approved_candidates) }}">
            </div>
            <div class="col-md-2">
                <label class="form-label">Max Premium Jobs</label>
                <input type="number" name="max_premium_jobs" class="form-control" placeholder="Unlimited" value="{{ old('max_premium_jobs', $plan?->max_premium_jobs) }}">
            </div>
            <div class="col-md-2">
                <label class="form-label">Resume Downloads</label>
                <input type="number" name="max_resume_downloads" class="form-control" placeholder="Unlimited" value="{{ old('max_resume_downloads', $plan?->max_resume_downloads) }}">
            </div>
            <div class="col-md-2">
                <label class="form-label">Resume Unlock Credits</label>
                <input type="number" name="resume_unlock_credits" class="form-control" placeholder="0" value="{{ old('resume_unlock_credits', $plan?->resume_unlock_credits) }}">
            </div>
            <div class="col-md-2">
                <label class="form-label">Email Credits</label>
                <input type="number" name="email_credits" class="form-control" placeholder="0" value="{{ old('email_credits', $plan?->email_credits) }}">
            </div>
            <div class="col-md-2">
                <label class="form-label">SMS Credits</label>
                <input type="number" name="sms_credits" class="form-control" placeholder="0" value="{{ old('sms_credits', $plan?->sms_credits) }}">
            </div>
            <div class="col-md-2">
                <label class="form-label">Referral Job Limit</label>
                <input type="number" name="referral_job_limit" class="form-control" placeholder="Unlimited" value="{{ old('referral_job_limit', $plan?->referral_job_limit) }}">
            </div>
            <div class="col-md-2">
                <label class="form-label">Referral Partner Limit</label>
                <input type="number" name="referral_partner_limit" class="form-control" placeholder="Unlimited" value="{{ old('referral_partner_limit', $plan?->referral_partner_limit) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">Credit Expiry (Days)</label>
                <input type="number" name="credit_expiry_days" class="form-control" placeholder="Tied to cycle" value="{{ old('credit_expiry_days', $plan?->credit_expiry_days) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">Max Rollover Credits</label>
                <input type="number" name="max_rollover_credits" class="form-control" placeholder="None / Unlimited" value="{{ old('max_rollover_credits', $plan?->max_rollover_credits) }}">
            </div>
            <div class="col-12">
                <label class="form-label">Description</label>
                <textarea name="description" rows="2" class="form-control">{{ old('description', $plan?->description) }}</textarea>
            </div>
            <div class="col-12 d-flex flex-wrap gap-4 pt-2">
                <div class="form-check">
                    <input type="hidden" name="allow_custom_domain" value="0">
                    <input class="form-check-input" type="checkbox" name="allow_custom_domain" value="1" id="cd" {{ old('allow_custom_domain', $plan ? $plan->allow_custom_domain : true) ? 'checked' : '' }}>
                    <label class="form-check-label" for="cd">Allow Custom Domains</label>
                </div>
                <div class="form-check">
                    <input type="hidden" name="allow_company_subdomain" value="0">
                    <input class="form-check-input" type="checkbox" name="allow_company_subdomain" value="1" id="sd" {{ old('allow_company_subdomain', $plan ? $plan->allow_company_subdomain : true) ? 'checked' : '' }}>
                    <label class="form-check-label" for="sd">Allow Company Subdomain</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="allow_company_admin_portal" value="1" id="cap" {{ old('allow_company_admin_portal', $plan ? $plan->allow_company_admin_portal : true) ? 'checked' : '' }}>
                    <label class="form-check-label" for="cap">Allow Company Admin Portal</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="allow_internal_search" value="1" id="is" {{ old('allow_internal_search', $plan ? $plan->allow_internal_search : true) ? 'checked' : '' }}>
                    <label class="form-check-label" for="is">Internal Candidate Search</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="allow_cross_company_search" value="1" id="ccs" {{ old('allow_cross_company_search', $plan?->allow_cross_company_search) ? 'checked' : '' }}>
                    <label class="form-check-label" for="ccs">Cross-Company Talent Search</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="allow_gmail_import" value="1" id="gm" {{ old('allow_gmail_import', $plan?->allow_gmail_import) ? 'checked' : '' }}>
                    <label class="form-check-label" for="gm">Gmail Resume Import</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="allow_csv_import" value="1" id="ci" {{ old('allow_csv_import', $plan ? $plan->allow_csv_import : true) ? 'checked' : '' }}>
                    <label class="form-check-label" for="ci">CSV/Excel Import</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="allow_csv_export" value="1" id="ce" {{ old('allow_csv_export', $plan ? $plan->allow_csv_export : true) ? 'checked' : '' }}>
                    <label class="form-check-label" for="ce">CSV/Excel Export</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="allow_shared_pool" value="1" id="sp" {{ old('allow_shared_pool', $plan?->allow_shared_pool) ? 'checked' : '' }}>
                    <label class="form-check-label" for="sp">Shared Resource Pool</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="allow_ai_features" value="1" id="ai" {{ old('allow_ai_features', $plan?->allow_ai_features) ? 'checked' : '' }}>
                    <label class="form-check-label" for="ai">AI Resume Tools</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="allow_credit_rollover" value="1" id="cr" {{ old('allow_credit_rollover', $plan?->allow_credit_rollover) ? 'checked' : '' }}>
                    <label class="form-check-label" for="cr">Allow Credit Rollover</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="ia" {{ old('is_active', $plan ? $plan->is_active : true) ? 'checked' : '' }}>
                    <label class="form-check-label" for="ia">Active Plan</label>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white"><h5 class="mb-0">Included Platform Features (Subscription Ceiling)</h5></div>
        <div class="card-body row g-2">
            @php $selected = old('included_features', $plan?->included_features ?? $features->pluck('key')->all()); @endphp
            @foreach($features as $feature)
                <div class="col-md-4">
                    <div class="form-check border rounded p-2">
                        <input class="form-check-input ms-1 me-2" type="checkbox" name="included_features[]" value="{{ $feature->key }}" id="feat_{{ $feature->id }}"
                            {{ in_array($feature->key, (array) $selected, true) ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold" for="feat_{{ $feature->id }}">{{ $feature->name }}</label>
                        <div class="small text-muted ps-4">{{ $feature->module_group }} ({{ $feature->key }})</div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <button type="submit" class="btn btn-primary">{{ $plan ? 'Update Plan' : 'Create Plan' }}</button>
</form>
@endsection
