@extends('company.layouts.app')

@section('title', ($member ? 'Edit Team Member' : 'Add Team Member') . ' - ' . config('app.name'))
@section('page-title', $member ? 'Edit Team Member' : 'Add Team Member')

@section('content')
<div class="dashboard-widg-bar d-block">
    <div class="card">
        <div class="card-body">
            <form action="{{ $member ? route('company.team.update', $member) : route('company.team.store') }}" method="POST">
                @csrf
                @if($member)
                    @method('PUT')
                @endif

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $member->name ?? '') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control" value="{{ old('email', $member->email ?? '') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" class="form-control" value="{{ old('phone', $member->phone ?? '') }}">
                    </div>
                    <div class="col-md-6"></div>
                    <div class="col-md-6">
                        <label class="form-label">Password {{ $member ? '(leave empty to keep current)' : '*' }}</label>
                        <input type="password" name="password" class="form-control" {{ $member ? '' : 'required' }}>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Confirm Password</label>
                        <input type="password" name="password_confirmation" class="form-control" {{ $member ? '' : 'required' }}>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label fw-bold">Assign Staff Roles</label>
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
                    <div class="col-md-12">
                        <div class="form-check">
                            <input type="checkbox" name="is_owner" value="1" class="form-check-input" id="is_owner"
                                   {{ old('is_owner', $member->is_owner ?? false) ? 'checked' : '' }}>
                            <label class="form-check-label" for="is_owner">Grant Company Co-Owner Permissions</label>
                        </div>
                        <div class="form-check mt-2">
                            <input type="checkbox" name="is_active" value="1" class="form-check-input" id="is_active"
                                   {{ old('is_active', $member->is_active ?? true) ? 'checked' : '' }}>
                            <label class="form-check-label" for="is_active">Active Team Member</label>
                        </div>
                    </div>
                </div>

                <div class="mt-4 d-flex justify-content-between">
                    <a href="{{ route('company.team.index') }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">{{ $member ? 'Save Team Member' : 'Invite Team Member' }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
