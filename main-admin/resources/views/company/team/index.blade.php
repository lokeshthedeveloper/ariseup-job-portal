@extends('company.layouts.app')

@section('title', 'Company Team Members - ' . config('app.name'))
@section('page-title', 'Company Team Members')
@section('page-subtitle', 'Manage HR managers, recruiters, blog writers, and finance staff in ' . $company->name . '.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('company.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Team Members</li>
@endsection

@section('page-actions')
    <a href="{{ route('company.team.create') }}" class="btn btn-primary btn-sm">
        <i class="fa-solid fa-user-plus"></i> Add Team Member
    </a>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Internal Staff &amp; Team</h5>
        <small class="text-muted">Control login status and assigned role permissions for company staff.</small>
    </div>
    <div class="card-body p-0">
        @if($members->isEmpty())
            @include('company.components.empty-state', [
                'icon' => 'fa-users-gear',
                'title' => 'No team members added yet',
                'description' => 'Invite recruiters, HR managers, or editors to collaborate in this company workspace.',
                'actionLabel' => 'Add Team Member',
                'actionUrl' => route('company.team.create'),
            ])
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Assigned Roles</th>
                            <th>Status</th>
                            <th>Last Login</th>
                            <th style="width: 170px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($members as $member)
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
                                        <span class="cp-badge-soft-info me-1">{{ $role->name }}</span>
                                    @empty
                                        <span class="text-muted small">{{ $member->is_owner ? 'Full Owner Access' : 'No Role' }}</span>
                                    @endforelse
                                </td>
                                <td>
                                    @canFeature('company_rbac.edit')
                                        <form action="{{ route('company.team.toggle-status', $member) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-{{ $member->is_active ? 'success' : 'secondary' }}">
                                                {{ $member->is_active ? 'Active' : 'Inactive' }}
                                            </button>
                                        </form>
                                    @else
                                        <span class="{{ $member->is_active ? 'cp-badge-soft-success' : 'cp-badge-soft-secondary' }}">
                                            {{ $member->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    @endcanFeature
                                </td>
                                <td class="small text-muted">{{ $member->last_login_at ? $member->last_login_at->diffForHumans() : 'Never' }}</td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="{{ route('company.team.edit', $member) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                        <form action="{{ route('company.team.destroy', $member) }}" method="POST" class="d-inline"
                                              onsubmit="return confirm('Remove this team member?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Remove team member">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    @if($members->hasPages())
        <div class="card-footer bg-white d-flex justify-content-end">{{ $members->links() }}</div>
    @endif
</div>
@endsection
