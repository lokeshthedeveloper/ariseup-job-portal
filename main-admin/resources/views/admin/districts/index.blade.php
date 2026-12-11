@extends('layouts.admin')

@section('title', 'Districts Management')

@section('content')
<div class="row mb-4">
    <div class="col-md-6">
        <h2><i class="bi bi-pin-map"></i> Districts Management</h2>
    </div>
    <div class="col-md-6 text-end">
        <a href="{{ route('admin.districts.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Add New District
        </a>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.districts.index') }}" class="row g-3 mb-3">
            <div class="col-md-3">
                <input type="text" name="search" class="form-control" placeholder="Search districts..." value="{{ request('search') }}">
            </div>
            <div class="col-md-2">
                <select name="country_id" class="form-select">
                    <option value="">All Countries</option>
                    @foreach($countries as $country)
                        <option value="{{ $country->id }}" {{ request('country_id') == $country->id ? 'selected' : '' }}>
                            {{ $country->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select name="state_id" class="form-select">
                    <option value="">All States</option>
                    @foreach($states as $state)
                        <option value="{{ $state->id }}" {{ request('state_id') == $state->id ? 'selected' : '' }}>
                            {{ $state->name }}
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
            <div class="col-md-2">
                <button type="submit" class="btn btn-outline-primary"><i class="bi bi-search"></i> Search</button>
                @if(request('search') || request('country_id') || request('state_id') || request('status') !== null)
                    <a href="{{ route('admin.districts.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x"></i></a>
                @endif
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>District</th>
                        <th>State</th>
                        <th>Country</th>
                        <th>Status</th>
                        <th width="200">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($districts as $district)
                        <tr>
                            <td>{{ ($districts->currentPage() - 1) * $districts->perPage() + $loop->iteration }}</td>
                            <td><strong>{{ $district->name }}</strong></td>
                            <td>{{ $district->state->name ?? 'N/A' }}</td>
                            <td>{{ $district->state->country->name ?? 'N/A' }}</td>
                            <td>
                                <form action="{{ route('admin.districts.toggle-status', $district) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-{{ $district->status ? 'success' : 'secondary' }}">
                                        {{ $district->status ? 'Active' : 'Inactive' }}
                                    </button>
                                </form>
                            </td>
                            <td>
                                <a href="{{ route('admin.districts.edit', $district) }}" class="btn btn-sm btn-warning">
                                    <i class="bi bi-pencil"></i> Edit
                                </a>
                                <form action="{{ route('admin.districts.destroy', $district) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Delete this district?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">No districts found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">{{ $districts->links() }}</div>
    </div>
</div>
@endsection
