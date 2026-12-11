@extends('company.layouts.app')

@section('title', 'Portal Role Permissions - ' . config('app.name'))
@section('page-title', 'Portal Role Permissions')

@section('content')
<div class="dashboard-widg-bar d-block">
    <div class="card mb-4">
        <div class="card-body d-flex flex-wrap gap-2 align-items-center justify-content-between">
            <div>
                <h4 class="mb-1">Configure Portal Role Capabilities</h4>
                <small class="text-muted">Control what Employer, Referral Partner, and Candidate accounts can do on {{ $company->name }}'s portal.</small>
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
            :features='@json($features)'
            :selected-permission-ids='@json($selectedPermissionIds)'
            :disabled-feature-keys='@json($disabledFeatureKeys)'
            :role-data='@json($portalRole)'
            :hide-role-metadata="true"
            submit-url="{{ route('company.portal-permissions.update', $activeTab) }}"
            http-method="put"
            submit-label="Save {{ ucfirst($activeTab) }} Portal Permissions"
        ></role-permission-matrix>
    </div>
</div>
@endsection
