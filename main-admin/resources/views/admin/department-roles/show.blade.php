@extends('layouts.admin')

@section('title', 'Department Role Details')

@section('content')
<div class="row mb-4">
    <div class="col-md-8">
        <h2><i class="bi bi-tags"></i> Department Role Details</h2>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="{{ route('admin.department-roles.index') }}">Department Roles</a></li>
                <li class="breadcrumb-item active">{{ $departmentRole->role_name }}</li>
            </ol>
        </nav>
    </div>
    <div class="col-md-4 text-end">
        <a href="{{ route('admin.department-roles.edit', $departmentRole) }}" class="btn btn-warning">
            <i class="bi bi-pencil"></i> Edit
        </a>
        <a href="{{ route('admin.department-roles.index') }}" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Back
        </a>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-header">
                <h5 class="mb-0">Department Role Information</h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-4">
                        <strong>Department:</strong>
                    </div>
                    <div class="col-md-8">
                        {{ $departmentRole->department->name ?? 'N/A' }}
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-4">
                        <strong>Role Name:</strong>
                    </div>
                    <div class="col-md-8">
                        {{ $departmentRole->role_name }}
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-4">
                        <strong>Status:</strong>
                    </div>
                    <div class="col-md-8">
                        <span class="badge bg-{{ $departmentRole->status ? 'success' : 'secondary' }}">
                            {{ $departmentRole->status ? 'Active' : 'Inactive' }}
                        </span>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-4">
                        <strong>Created At:</strong>
                    </div>
                    <div class="col-md-8">
                        {{ $departmentRole->created_at ? $departmentRole->created_at->format('F d, Y h:i A') : 'N/A' }}
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-4">
                        <strong>Last Updated:</strong>
                    </div>
                    <div class="col-md-8">
                        {{ $departmentRole->updated_at ? $departmentRole->updated_at->format('F d, Y h:i A') : 'N/A' }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-header">
                <h5 class="mb-0">Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="{{ route('admin.department-roles.edit', $departmentRole) }}" class="btn btn-warning">
                        <i class="bi bi-pencil"></i> Edit Department Role
                    </a>

                    <form action="{{ route('admin.department-roles.toggle-status', $departmentRole) }}"
                          method="POST">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-{{ $departmentRole->status ? 'secondary' : 'success' }} w-100">
                            <i class="bi bi-toggle-{{ $departmentRole->status ? 'off' : 'on' }}"></i>
                            {{ $departmentRole->status ? 'Deactivate' : 'Activate' }}
                        </button>
                    </form>

                    <form action="{{ route('admin.department-roles.destroy', $departmentRole) }}"
                          method="POST"
                          onsubmit="return confirm('Are you sure you want to delete this department role?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger w-100">
                            <i class="bi bi-trash"></i> Delete Department Role
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
