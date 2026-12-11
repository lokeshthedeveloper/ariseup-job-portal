@extends('company.layouts.app')

@section('title', 'Company Team Members - ' . config('app.name'))
@section('page-title', 'Company Team Members')

@section('content')
<div class="dashboard-widg-bar d-block">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h4 class="mb-0">Internal Staff &amp; Team</h4>
                <small class="text-muted">Invite HR managers, recruiters, blog writers, and finance managers under {{ $company->name }}.</small>
            </div>
            <a href="{{ route('company.team.create') }}" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-user-plus me-1"></i> Add Team Member
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Assigned Roles</th>
                            <th>Status</th>
                            <th>Last Login</th>
                            <th width="180">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($members as $member)
                            <tr>
                                <td>
                                    <strong>{{ $member->name }}</strong>
                                    @if($member->is_owner)
                                        <span class="badge bg-dark ms-1">Co-Owner</span>
                                    @endif
                                </td>
                                <td>{{ $member->email }}</td>
                                <td>
                                    @forelse($member->roles as $role)
                                        <span class="badge bg-info text-dark me-1">{{ $role->name }}</span>
                                    @empty
                                        <span class="text-muted small">{{ $member->is_owner ? 'Full Owner Access' : 'No Role' }}</span>
                                    @endforelse
                                </td>
                                <td>
                                    <form action="{{ route('company.team.toggle-status', $member) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-{{ $member->is_active ? 'success' : 'secondary' }}">
                                            {{ $member->is_active ? 'Active' : 'Inactive' }}
                                        </button>
                                    </form>
                                </td>
                                <td>{{ $member->last_login_at ? $member->last_login_at->diffForHumans() : 'Never' }}</td>
                                <td>
                                    <a href="{{ route('company.team.edit', $member) }}" class="btn btn-sm btn-warning">Edit</a>
                                    <form action="{{ route('company.team.destroy', $member) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Remove this team member?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">No staff members added yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $members->links() }}</div>
        </div>
    </div>
</div>
@endsection
