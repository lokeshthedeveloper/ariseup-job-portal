@extends('company.layouts.app')

@section('title', ($role ? 'Edit Role: ' . $role->name : 'Create Company Role') . ' - ' . config('app.name'))
@section('page-title', $role ? 'Edit Staff Role: ' . $role->name : 'Create Staff Role')
@section('page-subtitle', 'Assign feature permissions enabled by your company subscription plan.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('company.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('company.roles.index') }}">Staff Roles</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $role ? 'Edit Role' : 'Create Role' }}</li>
@endsection

@section('page-actions')
    <a href="{{ route('company.roles.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="fa-solid fa-arrow-left"></i> Back to Roles
    </a>
@endsection

@section('content')
<div id="app">
    <role-permission-matrix
        :features="{{ Js::from($features) }}"
        :selected-permission-ids="{{ Js::from($selectedPermissionIds) }}"
        :disabled-feature-keys="{{ Js::from($disabledFeatureKeys) }}"
        :role-data="{{ Js::from($role ?? new stdClass()) }}"
        submit-url="{{ $role ? route('company.roles.update', $role) : route('company.roles.store') }}"
        http-method="{{ $role ? 'put' : 'post' }}"
        redirect-url="{{ route('company.roles.index') }}"
        cancel-url="{{ route('company.roles.index') }}"
        header-title="{{ $role ? 'Edit Company Staff Role' : 'Create Company Staff Role' }}"
        header-subtitle="Assign permissions across features enabled by your subscription plan."
        submit-label="{{ $role ? 'Update Staff Role' : 'Create Staff Role' }}"
    ></role-permission-matrix>
</div>
@endsection
