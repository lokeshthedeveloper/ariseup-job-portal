@extends('company.layouts.app')

@section('title', ($member ? 'Edit Team Member' : 'Add Team Member') . ' - ' . config('app.name'))
@section('page-title', $member ? 'Edit Team Member' : 'Add Team Member')
@section('page-subtitle', 'Assign staff role permissions and workspace status for ' . ($company->name ?? 'your company') . '.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('company.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('company.team.index') }}">Team Members</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $member ? 'Edit' : 'Invite' }}</li>
@endsection

@section('page-actions')
    <a href="{{ route('company.team.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="fa-solid fa-arrow-left"></i> Back to Team
    </a>
@endsection

@section('content')
@php
    $selectedRoles = collect(old('role_ids', $assignedRoleIds))->map(fn ($id) => (int) $id)->all();
@endphp

<div class="card">
    <div class="card-body p-4">
        <form action="{{ $member ? route('company.team.update', $member) : route('company.team.store') }}" method="POST">
            @csrf
            @if($member)
                @method('PUT')
            @endif

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="team_name" class="form-label">Name <span class="text-danger">*</span></label>
                    <input type="text" id="team_name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $member->name ?? '') }}" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="team_email" class="form-label">Email <span class="text-danger">*</span></label>
                    <input type="email" id="team_email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $member->email ?? '') }}" required>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="team_phone" class="form-label">Phone</label>
                    <input type="text" id="team_phone" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $member->phone ?? '') }}">
                    @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6"></div>
                <div class="col-md-6">
                    <label for="team_password" class="form-label">Password {{ $member ? '(leave empty to keep current)' : '*' }}</label>
                    <input type="password" id="team_password" name="password" class="form-control @error('password') is-invalid @enderror" {{ $member ? '' : 'required' }}>
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="team_password_confirmation" class="form-label">Confirm Password</label>
                    <input type="password" id="team_password_confirmation" name="password_confirmation" class="form-control" {{ $member ? '' : 'required' }}>
                </div>
                <div class="col-md-12">
                    <label class="form-label fw-semibold">Assign Staff Roles</label>
                    <div class="row g-2">
                        @foreach($roles as $role)
                            <div class="col-md-4">
                                <div class="form-check border rounded p-3 h-100">
                                    <input class="form-check-input" type="checkbox" name="role_ids[]" value="{{ $role->id }}"
                                           id="role_{{ $role->id }}" @checked(in_array((int) $role->id, $selectedRoles, true))>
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
                               @checked(old('is_owner', $member->is_owner ?? false))>
                        <label class="form-check-label" for="is_owner">Grant Company Co-Owner Permissions</label>
                    </div>
                    <div class="form-check mt-2">
                        <input type="checkbox" name="is_active" value="1" class="form-check-input" id="is_active"
                               @checked(old('is_active', $member->is_active ?? true))>
                        <label class="form-check-label" for="is_active">Active Team Member</label>
                    </div>
                </div>
            </div>

            <div class="mt-4 d-flex justify-content-between">
                <a href="{{ route('company.team.index') }}" class="btn btn-outline-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">{{ $member ? 'Save Team Member' : 'Invite Team Member' }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
