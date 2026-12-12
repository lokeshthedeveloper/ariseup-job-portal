@extends('company.layouts.app')

@section('title', 'Company Staff Roles - ' . config('app.name'))
@section('page-title', 'Staff Roles & Permissions')
@section('page-subtitle', 'Configure feature-wise roles for internal staff accounts in ' . ($company->name ?? 'your workspace') . '.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('company.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Staff Roles</li>
@endsection

@section('page-actions')
    <a href="{{ route('company.roles.create') }}" class="btn btn-primary btn-sm">
        <i class="fa-solid fa-plus"></i> New Staff Role
    </a>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Company Staff Roles</h5>
        <small class="text-muted">Assign fine-grained module permissions up to your active subscription ceiling.</small>
    </div>
    <div class="card-body p-0">
        @if($roles->isEmpty())
            @include('company.components.empty-state', [
                'icon' => 'fa-user-shield',
                'title' => 'No staff roles configured yet',
                'description' => 'Create a custom role to delegate HR, recruitment, or finance permissions.',
                'actionLabel' => 'New Staff Role',
                'actionUrl' => route('company.roles.create'),
            ])
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Role Name</th>
                            <th>Permissions</th>
                            <th>Status</th>
                            <th>Type</th>
                            <th style="width: 170px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($roles as $role)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $role->name }}</div>
                                    @if($role->description)
                                        <div class="small text-muted">{{ $role->description }}</div>
                                    @endif
                                </td>
                                <td><span class="cp-badge-soft-info">{{ $role->permissions_count }} permissions</span></td>
                                <td>
                                    <span class="{{ $role->is_active ? 'cp-badge-soft-success' : 'cp-badge-soft-secondary' }}">
                                        {{ $role->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td>
                                    @if($role->is_system)
                                        <span class="badge bg-dark">System Default</span>
                                    @else
                                        <span class="badge bg-light text-dark border">Custom</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="{{ route('company.roles.edit', $role) }}" class="btn btn-sm btn-outline-primary">Matrix</a>
                                        @if(!$role->is_system)
                                            <form action="{{ route('company.roles.destroy', $role) }}" method="POST" class="d-inline"
                                                  onsubmit="return confirm('Delete this company role?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete role">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
