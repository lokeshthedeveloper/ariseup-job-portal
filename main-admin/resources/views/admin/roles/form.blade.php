@extends('layouts.admin')

@section('title', $role ? 'Edit Admin Role' : 'Create Admin Role')
@section('page-title', $role ? 'Edit Admin Role: ' . $role->name : 'Create Admin Role')
@section('page-subtitle', 'Toggle granular feature actions for this platform administrator role.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.roles.index') }}">Admin Roles</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $role ? 'Edit' : 'Create' }}</li>
@endsection

@section('page-actions')
    <a href="{{ route('admin.roles.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left"></i> Back to Roles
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
        submit-url="{{ $role ? route('admin.roles.update', $role) : route('admin.roles.store') }}"
        http-method="{{ $role ? 'put' : 'post' }}"
        redirect-url="{{ route('admin.roles.index') }}"
        cancel-url="{{ route('admin.roles.index') }}"
        header-title="{{ $role ? 'Edit Platform Role' : 'New Platform Role' }}"
        header-subtitle="Configure platform modules accessible to admin staff assigned to this role."
        submit-label="{{ $role ? 'Update Admin Role' : 'Create Admin Role' }}"
    ></role-permission-matrix>
</div>
@endsection
