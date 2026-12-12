@extends('layouts.admin')

@section('title', 'Company Default Role Templates')
@section('page-title', 'Company Default Role Templates')
@section('page-subtitle', 'Templates automatically cloned into approved companies, filtered by each company plan and overrides.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Company Default Roles</li>
@endsection

@section('page-actions')
    <form action="{{ route('admin.company-default-roles.sync-all') }}" method="POST" class="d-inline">
        @csrf
        <button type="submit" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-arrow-repeat"></i> Sync Missing Templates
        </button>
    </form>
    <a href="{{ route('admin.company-default-roles.create') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-circle"></i> New Template
    </a>
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Template Name</th>
                        <th>Portal Target</th>
                        <th>Permissions</th>
                        <th>Default</th>
                        <th>Status</th>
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
                            <td>
                                <span class="badge bg-primary">{{ ucfirst($role->target_scope ?? 'company') }}</span>
                            </td>
                            <td><span class="badge bg-info text-dark">{{ $role->permissions_count }} permissions</span></td>
                            <td>
                                @if($role->is_default)
                                    <span class="badge bg-success">Default</span>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-{{ $role->is_active ? 'success' : 'secondary' }}">
                                    {{ $role->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td>
                                <a href="{{ route('admin.company-default-roles.edit', $role) }}" class="btn btn-sm btn-warning">
                                    <i class="bi bi-pencil"></i> Matrix
                                </a>
                                @if(!$role->is_system)
                                    <form action="{{ route('admin.company-default-roles.destroy', $role) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Delete this template?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">No company default role templates found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
