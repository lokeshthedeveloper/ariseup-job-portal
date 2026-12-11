@extends('layouts.admin')

@section('title', 'Edit Admin Staff User')

@section('content')
<div class="mb-4">
    <h2><i class="bi bi-pencil-square"></i> Edit Admin Staff User: {{ $user->name }}</h2>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <form action="{{ route('admin.users.update', $user) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Full Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" value="{{ old('username', $user->username) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email Address <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Phone</label>
                    <input type="text" name="phone" class="form-control" value="{{ old('phone', $user->phone) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">New Password (optional)</label>
                    <input type="password" name="password" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Confirm Password</label>
                    <input type="password" name="password_confirmation" class="form-control">
                </div>
                <div class="col-md-12">
                    <label class="form-label fw-bold">Assign Admin Roles</label>
                    <div class="row g-2">
                        @foreach($roles as $role)
                            <div class="col-md-4">
                                <div class="form-check border rounded p-2">
                                    <input class="form-check-input" type="checkbox" name="role_ids[]" value="{{ $role->id }}"
                                           id="role_{{ $role->id }}" {{ in_array($role->id, $assignedRoleIds) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="role_{{ $role->id }}">
                                        <strong>{{ $role->name }}</strong>
                                        @if($role->description)
                                            <div class="small text-muted">{{ $role->description }}</div>
                                        @endif
                                    </label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-check">
                        <input type="checkbox" name="is_super_admin" value="1" class="form-check-input" id="is_super_admin"
                               {{ old('is_super_admin', $user->is_super_admin) ? 'checked' : '' }}>
                        <label class="form-check-label" for="is_super_admin">Grant Unrestricted Super Admin Bypass</label>
                    </div>
                    <div class="form-check mt-2">
                        <input type="checkbox" name="is_active" value="1" class="form-check-input" id="is_active"
                               {{ old('is_active', $user->is_active) ? 'checked' : '' }}>
                        <label class="form-check-label" for="is_active">Active Account</label>
                    </div>
                </div>
            </div>
            <div class="mt-4 d-flex justify-content-between">
                <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Save Admin User</button>
            </div>
        </form>
    </div>
</div>
@endsection
