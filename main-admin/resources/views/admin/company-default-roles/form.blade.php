@extends('layouts.admin')

@section('title', $role ? 'Edit Default Role Template' : 'Create Default Role Template')
@section('page-title', $role ? 'Edit Default Template: ' . $role->name : 'Create Default Role Template')
@section('page-subtitle', 'Configure default permissions pushed to tenant portals upon company approval.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.company-default-roles.index') }}">Company Default Roles</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $role ? 'Edit' : 'Create' }}</li>
@endsection

@section('page-actions')
    <a href="{{ route('admin.company-default-roles.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left"></i> Back to Templates
    </a>
@endsection

@push('vue_assets')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
@endpush

@section('content')
<div id="rbac-app">
    <role-permission-matrix
        :features="{{ Js::from($features) }}"
        :selected-permission-ids="{{ Js::from($selectedPermissionIds) }}"
        :role-data="{{ Js::from($role ?? new stdClass()) }}"
        :target-scopes="{{ Js::from($targetScopes) }}"
        submit-url="{{ $role ? route('admin.company-default-roles.update', $role) : route('admin.company-default-roles.store') }}"
        http-method="{{ $role ? 'put' : 'post' }}"
        redirect-url="{{ route('admin.company-default-roles.index') }}"
        cancel-url="{{ route('admin.company-default-roles.index') }}"
        header-title="{{ $role ? 'Edit Tenant Default Role Template' : 'New Tenant Default Role Template' }}"
        header-subtitle="When a company is approved, enabled features from this template are automatically provisioned."
        submit-label="{{ $role ? 'Update Template' : 'Create Template' }}"
    ></role-permission-matrix>
</div>
@endsection
