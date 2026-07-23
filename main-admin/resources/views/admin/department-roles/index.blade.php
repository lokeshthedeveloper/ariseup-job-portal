@extends('layouts.admin')

@section('title', 'Department Roles Management')

@section('content')
<div class="row mb-4">
    <div class="col-md-6">
        <h2><i class="bi bi-tags"></i> Department Roles Management</h2>
    </div>
    <div class="col-md-6 text-end">
        <a href="{{ route('admin.department-roles.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Add New Department Role
        </a>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <!-- Search and Filter -->
        <form method="GET" action="{{ route('admin.department-roles.index') }}" class="row g-3 mb-3">
            <div class="col-md-3">
                <input type="text" name="search" class="form-control" placeholder="Search role name..."
                       value="{{ request('search') }}">
            </div>
            <div class="col-md-3">
                <select name="department_id" class="form-select">
                    <option value="">All Departments</option>
                    @foreach($departments as $department)
                        <option value="{{ $department->id }}" {{ request('department_id') == $department->id ? 'selected' : '' }}>
                            {{ $department->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Active</option>
                    <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-outline-primary">
                    <i class="bi bi-search"></i> Search
                </button>
                @if(request('search') || request('department_id') || request('status') !== null)
                    <a href="{{ route('admin.department-roles.index') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-x"></i> Clear
                    </a>
                @endif
            </div>
        </form>

        <!-- Department Roles Table -->
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Department</th>
                        <th>Role Name</th>
                        <th>Status</th>
                        <th width="250">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($departmentRoles as $departmentRole)
                        <tr>
                            <td>{{ ($departmentRoles->currentPage() - 1) * $departmentRoles->perPage() + $loop->iteration }}</td>
                            <td>{{ $departmentRole->department->name ?? 'N/A' }}</td>
                            <td><strong>{{ $departmentRole->role_name }}</strong></td>
                            <td>
                                <form action="{{ route('admin.department-roles.toggle-status', $departmentRole) }}"
                                      method="POST" style="display: inline;">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-{{ $departmentRole->status ? 'success' : 'secondary' }}">
                                        {{ $departmentRole->status ? 'Active' : 'Inactive' }}
                                    </button>
                                </form>
                            </td>
                            <td>
                                <div class="btn-group" role="group">
                                    <a href="{{ route('admin.department-roles.show', $departmentRole) }}"
                                       class="btn btn-sm btn-info" title="View">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('admin.department-roles.edit', $departmentRole) }}"
                                       class="btn btn-sm btn-warning" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="{{ route('admin.department-roles.destroy', $departmentRole) }}"
                                          method="POST" style="display: inline;"
                                          onsubmit="return confirm('Are you sure you want to delete this department role?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4">
                                <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                                <p class="text-muted mt-2">No department roles found.</p>
                                <a href="{{ route('admin.department-roles.create') }}" class="btn btn-primary">
                                    <i class="bi bi-plus-circle"></i> Create First Department Role
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($departmentRoles->hasPages())
            <div class="mt-3">
                {{ $departmentRoles->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
