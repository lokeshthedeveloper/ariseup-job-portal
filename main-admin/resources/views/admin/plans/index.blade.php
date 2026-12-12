@extends('layouts.admin')

@section('title', 'Subscription Plans')
@section('page-title', 'Subscription Plans & Feature Entitlements')
@section('page-subtitle', 'Manage platform subscription tiers, job/employer quotas, domain flags, and tenant assignments.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Subscription Plans</li>
@endsection

@section('page-actions')
    @canFeature('plans_subscriptions.create')
        <a href="{{ route('admin.plans.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg"></i> Create Plan
        </a>
    @endcanFeature
@endsection

@section('content')

<div class="row g-3 mb-4">
    @forelse($plans as $plan)
        <div class="col-md-4">
            <div class="card shadow-sm h-100 {{ !$plan->is_active ? 'opacity-75' : '' }}">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-0">{{ $plan->name }}</h5>
                        <small class="text-muted text-uppercase">{{ $plan->tier }} · {{ $plan->target_role }}</small>
                    </div>
                    <span class="badge bg-{{ $plan->is_active ? 'success' : 'secondary' }}">{{ $plan->is_active ? 'Active' : 'Inactive' }}</span>
                </div>
                <div class="card-body">
                    <div class="fs-4 fw-bold text-primary mb-2">
                        {{ $plan->currency }} {{ number_format((float) $plan->price_monthly, 2) }} <small class="fs-6 text-muted">/ mo</small>
                    </div>
                    <div class="small text-muted mb-3">Yearly: {{ $plan->currency }} {{ number_format((float) $plan->price_yearly, 2) }}</div>
                    <p class="small">{{ $plan->description }}</p>
                    <ul class="list-unstyled small mb-3">
                        <li><i class="bi bi-briefcase me-1"></i> Max Jobs: <strong>{{ $plan->max_job_posts ?? 'Unlimited' }}</strong></li>
                        <li><i class="bi bi-person-check me-1"></i> Candidates: <strong>{{ $plan->max_approved_candidates ?? 'Unlimited' }}</strong></li>
                        <li><i class="bi bi-building me-1"></i> Max Employers / Staff: <strong>{{ $plan->max_employers ?? '∞' }} / {{ $plan->max_staff_accounts ?? '∞' }}</strong></li>
                        <li><i class="bi bi-coin me-1"></i> Credits (Unlock/Email/SMS): <strong>{{ $plan->resume_unlock_credits ?? '0' }} / {{ $plan->email_credits ?? '0' }} / {{ $plan->sms_credits ?? '0' }}</strong></li>
                        <li><i class="bi bi-lightning me-1"></i> Subdomain: <strong>{{ $plan->allow_company_subdomain ? 'Allowed' : 'Disallowed' }}</strong> · Custom Domain: <strong>{{ $plan->allow_custom_domain ? 'Allowed' : 'Disallowed' }}</strong></li>
                        <li><i class="bi bi-search me-1"></i> Network Search: <strong>{{ $plan->allow_cross_company_search ? 'Yes' : 'No' }}</strong></li>
                        <li><i class="bi bi-stars me-1"></i> Included Features: <strong>{{ count((array) $plan->included_features) }}</strong></li>
                        <li><i class="bi bi-check2-circle me-1"></i> Assigned Companies: <strong>{{ $plan->companies_count }}</strong></li>
                    </ul>
                    <div class="d-flex flex-wrap gap-1 pt-1">
                        <form action="{{ route('admin.plans.domain-flags', $plan) }}" method="POST" class="d-inline">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="allow_company_subdomain" value="{{ $plan->allow_company_subdomain ? '0' : '1' }}">
                            <button type="submit" class="btn btn-sm btn-outline-{{ $plan->allow_company_subdomain ? 'warning' : 'success' }}">
                                {{ $plan->allow_company_subdomain ? 'Disallow Subdomain' : 'Allow Subdomain' }}
                            </button>
                        </form>
                        <form action="{{ route('admin.plans.domain-flags', $plan) }}" method="POST" class="d-inline">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="allow_custom_domain" value="{{ $plan->allow_custom_domain ? '0' : '1' }}">
                            <button type="submit" class="btn btn-sm btn-outline-{{ $plan->allow_custom_domain ? 'warning' : 'success' }}">
                                {{ $plan->allow_custom_domain ? 'Disallow Custom Domain' : 'Allow Custom Domain' }}
                            </button>
                        </form>
                    </div>
                </div>
                <div class="card-footer bg-white d-flex justify-content-between">
                    <a href="{{ route('admin.plans.edit', $plan) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                    @if($plan->companies_count === 0)
                        <form action="{{ route('admin.plans.destroy', $plan) }}" method="POST" onsubmit="return confirm('Delete this plan?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    @empty
        <div class="col-12"><div class="alert alert-info">No subscription plans defined yet.</div></div>
    @endforelse
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white"><h5 class="mb-0">Company Plan Assignments</h5></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Company</th>
                    <th>Current Plan</th>
                    <th>Status</th>
                    <th>Assign / Switch Plan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($companies as $company)
                    <tr>
                        <td class="fw-semibold">{{ $company->name }}</td>
                        <td>{{ $company->subscriptionPlan?->name ?: 'Unassigned (Default Access)' }}</td>
                        <td>
                            <span class="badge bg-{{ $company->subscription_status === 'active' ? 'success' : 'secondary' }}">
                                {{ ucfirst($company->subscription_status ?? 'trial') }}
                            </span>
                            @if($company->subscription_ends_at)
                                <small class="text-muted ms-1">until {{ $company->subscription_ends_at->format('d M Y') }}</small>
                            @endif
                        </td>
                        <td>
                            <form action="{{ route('admin.companies.assign-plan', $company) }}" method="POST" class="d-flex gap-2">
                                @csrf
                                <select name="plan_id" class="form-select form-select-sm" style="max-width: 220px;">
                                    @foreach($plans as $plan)
                                        <option value="{{ $plan->id }}" {{ (int) $company->subscription_plan_id === (int) $plan->id ? 'selected' : '' }}>{{ $plan->name }}</option>
                                    @endforeach
                                </select>
                                <select name="billing_cycle" class="form-select form-select-sm" style="max-width: 120px;">
                                    <option value="monthly">Monthly</option>
                                    <option value="quarterly">Quarterly</option>
                                    <option value="yearly">Yearly</option>
                                    <option value="custom">Custom</option>
                                </select>
                                <button type="submit" class="btn btn-sm btn-primary">Assign</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
