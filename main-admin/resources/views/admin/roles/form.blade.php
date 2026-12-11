@extends('layouts.admin')

@section('title', $role ? 'Edit Admin Role' : 'Create Admin Role')

@push('vue_assets')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
@endpush

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="bi bi-shield-check"></i> {{ $role ? 'Edit Admin Role: ' . $role->name : 'Create Admin Role' }}</h2>
        <p class="text-muted mb-0">Toggle granular feature actions for this platform administrator role.</p>
    </div>
    <a href="{{ route('admin.roles.index') }}" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Back to Roles
    </a>
</div>

<div id="rbac-app">
    <role-permission-matrix
        :features='@json($features)'
        :selected-permission-ids='@json($selectedPermissionIds)'
        :role-data='@json($role ?? new stdClass())'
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
