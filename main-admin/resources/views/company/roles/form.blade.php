@extends('company.layouts.app')

@section('title', ($role ? 'Edit Role: ' . $role->name : 'Create Company Role') . ' - ' . config('app.name'))
@section('page-title', $role ? 'Edit Staff Role' : 'Create Staff Role')

@section('content')
<div class="dashboard-widg-bar d-block">
    <div id="app">
        <role-permission-matrix
            :features='@json($features)'
            :selected-permission-ids='@json($selectedPermissionIds)'
            :disabled-feature-keys='@json($disabledFeatureKeys)'
            :role-data='@json($role ?? new stdClass())'
            submit-url="{{ $role ? route('company.roles.update', $role) : route('company.roles.store') }}"
            http-method="{{ $role ? 'put' : 'post' }}"
            redirect-url="{{ route('company.roles.index') }}"
            cancel-url="{{ route('company.roles.index') }}"
            header-title="{{ $role ? 'Edit Company Staff Role' : 'Create Company Staff Role' }}"
            header-subtitle="Assign permissions across features enabled by your subscription plan."
            submit-label="{{ $role ? 'Update Staff Role' : 'Create Staff Role' }}"
        ></role-permission-matrix>
    </div>
</div>
@endsection
