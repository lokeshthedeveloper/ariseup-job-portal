@extends('layouts.admin')

@section('title', $role ? 'Edit Default Role Template' : 'Create Default Role Template')

@push('vue_assets')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
@endpush

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="bi bi-diagram-3"></i> {{ $role ? 'Edit Default Template: ' . $role->name : 'Create Default Role Template' }}</h2>
        <p class="text-muted mb-0">Configure default permissions pushed to tenant portals upon company approval.</p>
    </div>
    <a href="{{ route('admin.company-default-roles.index') }}" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Back to Templates
    </a>
</div>

<div id="rbac-app">
    <role-permission-matrix
        :features='@json($features)'
        :selected-permission-ids='@json($selectedPermissionIds)'
        :role-data='@json($role ?? new stdClass())'
        :target-scopes='@json($targetScopes)'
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
