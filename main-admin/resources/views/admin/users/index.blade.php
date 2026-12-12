@extends('layouts.admin')

@section('title', 'Admin Staff Users')
@section('page-title', 'Admin Staff Users')
@section('page-subtitle', 'Manage internal platform administrators and assign feature-wise Admin roles.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Admin Users</li>
@endsection

@section('page-actions')
    <a href="{{ route('admin.users.create') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-person-plus"></i> Add Admin User
    </a>
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.users.index') }}" class="row g-2 mb-3">
            <div class="col-md-4">
                <input type="text" name="search" class="form-control" placeholder="Search name, email, username..." value="{{ request('search') }}">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-outline-primary"><i class="bi bi-search"></i> Search</button>
                @if(request('search'))
                    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Clear</a>
                @endif
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email / Username</th>
                        <th>Assigned Roles</th>
                        <th>Status</th>
                        <th>Last Login</th>
                        <th width="190">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($admins as $admin)
                        <tr>
                            <td>
                                <strong>{{ $admin->name }}</strong>
                                @if($admin->is_super_admin)
                                    <span class="badge bg-dark ms-1">Root Super Admin</span>
                                @endif
                            </td>
                            <td>
                                <div>{{ $admin->email }}</div>
                                @if($admin->username)
                                    <small class="text-muted">{{ '@' . $admin->username }}</small>
                                @endif
                            </td>
                            <td>
                                @forelse($admin->roles as $role)
                                    <span class="badge bg-info text-dark me-1">{{ $role->name }}</span>
                                @empty
                                    <span class="text-muted small">{{ $admin->is_super_admin ? 'Full Access' : 'No Role' }}</span>
                                @endforelse
                            </td>
                            <td>
                                <form action="{{ route('admin.users.toggle-status', $admin) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-{{ $admin->is_active ? 'success' : 'secondary' }}">
                                        {{ $admin->is_active ? 'Active' : 'Inactive' }}
                                    </button>
                                </form>
                            </td>
                            <td>{{ $admin->last_login_at ? $admin->last_login_at->diffForHumans() : 'Never' }}</td>
                            <td>
                                <a href="{{ route('admin.users.edit', $admin) }}" class="btn btn-sm btn-warning">
                                    <i class="bi bi-pencil"></i> Edit
                                </a>
                                @if((int) auth('admin')->id() !== (int) $admin->id)
                                    <form action="{{ route('admin.users.destroy', $admin) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Delete this admin user?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">No admin staff accounts found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $admins->links() }}</div>
    </div>
</div>
@endsection
