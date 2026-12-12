@extends('layouts.admin')

@section('title', $meta['title'])
@section('page-title', $meta['title'])
@section('page-subtitle', 'Manage platform ' . strtolower($meta['title']) . ' master records.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $meta['title'] }}</li>
@endsection

@section('page-actions')
    <a href="{{ route($meta['routePrefix'] . '.create') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-circle"></i> Add {{ $meta['singular'] }}
    </a>
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        <form method="GET" action="{{ route($meta['routePrefix'] . '.index') }}" class="row g-3 mb-3">
            <div class="col-md-4">
                <input type="text" name="search" class="form-control" placeholder="Search..." value="{{ request('search') }}">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Active</option>
                    <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
            <div class="col-md-5">
                <button type="submit" class="btn btn-outline-primary"><i class="bi bi-search"></i> Search</button>
                @if(request('search') || request('status') !== null)
                    <a href="{{ route($meta['routePrefix'] . '.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x"></i> Clear</a>
                @endif
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        @if($meta['extraField'])
                            <th>{{ ucfirst($meta['extraField']) }}</th>
                        @endif
                        <th>Status</th>
                        <th>Created</th>
                        <th width="200">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $item)
                        <tr>
                            <td>{{ ($items->currentPage() - 1) * $items->perPage() + $loop->iteration }}</td>
                            <td><strong>{{ $item->name }}</strong></td>
                            @if($meta['extraField'])
                                <td>{{ $item->{$meta['extraField']} ?? 'N/A' }}</td>
                            @endif
                            <td>
                                <form action="{{ route($meta['routePrefix'] . '.toggle-status', $item) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-{{ $item->status ? 'success' : 'secondary' }}">
                                        {{ $item->status ? 'Active' : 'Inactive' }}
                                    </button>
                                </form>
                            </td>
                            <td>{{ $item->created_at?->format('M d, Y') }}</td>
                            <td>
                                <div class="btn-group">
                                    <a href="{{ route($meta['routePrefix'] . '.edit', $item) }}" class="btn btn-sm btn-warning">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="{{ route($meta['routePrefix'] . '.destroy', $item) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Delete this {{ strtolower($meta['singular']) }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $meta['extraField'] ? 6 : 5 }}" class="text-center text-muted py-4">No records found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($items->hasPages())
            <div class="mt-3">{{ $items->links() }}</div>
        @endif
    </div>
</div>
@endsection
