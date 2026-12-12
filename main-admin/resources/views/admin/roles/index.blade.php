@extends('layouts.admin')

@section('title', 'Admin Roles & Permissions')
@section('page-title', 'Admin Roles & Feature Permissions')
@section('page-subtitle', 'Define internal administrator roles with feature-wise access across the platform.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Admin Roles</li>
@endsection

@section('page-actions')
    <a href="{{ route('admin.roles.create') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-circle"></i> New Admin Role
    </a>
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Role Name</th>
                        <th>Slug</th>
                        <th>Permissions</th>
                        <th>Status</th>
                        <th>Type</th>
                        <th width="180">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($roles as $role)
                        <tr>
                            <td>
                                <strong>{{ $role->name }}</strong>
                                @if($role->description)
                                    <div class="small text-muted">{{ $role->description }}</div>
                                @endif
                            </td>
                            <td><code>{{ $role->slug }}</code></td>
                            <td><span class="badge bg-info text-dark">{{ $role->permissions_count }} permissions</span></td>
                            <td>
                                <span class="badge bg-{{ $role->is_active ? 'success' : 'secondary' }}">
                                    {{ $role->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td>
                                @if($role->is_system)
                                    <span class="badge bg-dark">System</span>
                                @else
                                    <span class="badge bg-light text-dark border">Custom</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('admin.roles.edit', $role) }}" class="btn btn-sm btn-warning">
                                    <i class="bi bi-pencil"></i> Matrix
                                </a>
                                @if(!$role->is_system)
                                    <form action="{{ route('admin.roles.destroy', $role) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Delete this admin role?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">No admin roles defined yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
