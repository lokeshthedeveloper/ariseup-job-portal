@extends('layouts.admin')

@section('title', 'Company Default Role Templates')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h2 class="mb-1"><i class="bi bi-diagram-3"></i> Company Default Role Templates</h2>
        <p class="text-muted mb-0">Templates automatically cloned into approved companies, filtered by each company's plan and feature overrides.</p>
    </div>
    <div class="d-flex gap-2">
        <form action="{{ route('admin.company-default-roles.sync-all') }}" method="POST" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-outline-primary">
                <i class="bi bi-arrow-repeat"></i> Sync Missing Templates to Companies
            </button>
        </form>
        <a href="{{ route('admin.company-default-roles.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> New Template
        </a>
    </div>
</div>

<div class="card shadow-sm">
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
