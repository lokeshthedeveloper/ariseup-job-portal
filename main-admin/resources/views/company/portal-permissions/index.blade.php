@extends('company.layouts.app')

@section('title', 'Portal Role Permissions - ' . config('app.name'))
@section('page-title', 'Portal Role Permissions')
@section('page-subtitle', 'Configure what Employer, Referral Partner, and Candidate portals may access on ' . $company->name . '.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('company.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Portal Permissions</li>
@endsection

@section('content')
@php
    $canConfigurePortalRoles = \Illuminate\Support\Facades\Blade::check('canFeature', 'company_rbac.configure_portal_roles');
@endphp

<div class="card mb-4">
    <div class="card-body d-flex flex-wrap gap-3 align-items-center justify-content-between">
        <div>
            <h5 class="mb-1">Configure Portal Role Capabilities</h5>
            <small class="text-muted">Control feature capabilities per portal persona within your company subscription ceiling.</small>
        </div>
        <div class="btn-group">
            <a href="{{ route('company.portal-permissions.index', ['role' => 'employer']) }}"
               class="btn btn-sm {{ $activeTab === 'employer' ? 'btn-primary' : 'btn-outline-primary' }}">
                Employer Portal
            </a>
            <a href="{{ route('company.portal-permissions.index', ['role' => 'referral']) }}"
               class="btn btn-sm {{ $activeTab === 'referral' ? 'btn-primary' : 'btn-outline-primary' }}">
                Referral Partners
            </a>
            <a href="{{ route('company.portal-permissions.index', ['role' => 'employee']) }}"
               class="btn btn-sm {{ $activeTab === 'employee' ? 'btn-primary' : 'btn-outline-primary' }}">
                Employees / Candidates
            </a>
        </div>
    </div>
</div>

<div id="app">
    <role-permission-matrix
        :features="{{ Js::from($features) }}"
        :selected-permission-ids="{{ Js::from($selectedPermissionIds) }}"
        :disabled-feature-keys="{{ Js::from($disabledFeatureKeys) }}"
        :role-data="{{ Js::from($portalRole) }}"
        :hide-role-metadata="true"
        :read-only="{{ $canConfigurePortalRoles ? 'false' : 'true' }}"
        submit-url="{{ route('company.portal-permissions.update', $activeTab) }}"
        http-method="put"
        submit-label="Save {{ ucfirst($activeTab) }} Portal Permissions"
    ></role-permission-matrix>
</div>
@endsection
