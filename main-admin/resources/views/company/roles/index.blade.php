@extends('company.layouts.app')

@section('title', 'Company Staff Roles - ' . config('app.name'))
@section('page-title', 'Staff Roles & Permissions')

@section('content')
<div class="dashboard-widg-bar d-block">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h4 class="mb-0">Company Staff Roles</h4>
                <small class="text-muted">Configure feature-wise roles for your internal staff members.</small>
            </div>
            <a href="{{ route('company.roles.create') }}" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-plus me-1"></i> New Staff Role
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Role Name</th>
                            <th>Permissions</th>
                            <th>Status</th>
                            <th>Type</th>
                            <th width="160">Actions</th>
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
                                <td><span class="badge bg-info text-dark">{{ $role->permissions_count }} permissions</span></td>
                                <td>
                                    <span class="badge bg-{{ $role->is_active ? 'success' : 'secondary' }}">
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
                                    <a href="{{ route('company.roles.edit', $role) }}" class="btn btn-sm btn-warning">Matrix</a>
                                    @if(!$role->is_system)
                                        <form action="{{ route('company.roles.destroy', $role) }}" method="POST" class="d-inline"
                                              onsubmit="return confirm('Delete this company role?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No staff roles configured yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
