@extends('company.layouts.app')

@section('title', 'Pricing List - ' . config('app.name'))
@section('page-title', 'Pricing List Showcase')

@section('content')
<div class="dashboard-widg-bar d-block">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h4 class="mb-0">Pricing Packages</h4>
                <small class="text-muted">Manage pricing plans shown on <code>/pricing</code> across your white-label portal.</small>
            </div>
            <a href="{{ route('company.pricing.create') }}" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-plus me-1"></i> Add Pricing Card
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Plan Name</th>
                            <th>Audience</th>
                            <th>Price</th>
                            <th>Cycle</th>
                            <th>Status</th>
                            <th width="160">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $item)
                            <tr>
                                <td>
                                    <strong>{{ $item->name }}</strong>
                                    @if($item->badge_text) <span class="badge bg-info text-dark ms-1">{{ $item->badge_text }}</span> @endif
                                </td>
                                <td><span class="badge bg-primary">{{ ucfirst($item->audience) }}</span></td>
                                <td>{{ $item->currency }} {{ number_format((float) $item->price, 2) }}</td>
                                <td>{{ ucfirst(str_replace('_', ' ', $item->billing_cycle)) }}</td>
                                <td><span class="badge bg-{{ $item->is_active ? 'success' : 'secondary' }}">{{ $item->is_active ? 'Active' : 'Hidden' }}</span></td>
                                <td>
                                    <a href="{{ route('company.pricing.edit', $item) }}" class="btn btn-sm btn-warning">Edit</a>
                                    <form action="{{ route('company.pricing.destroy', $item) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this pricing plan?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No pricing cards configured yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $items->links() }}</div>
        </div>
    </div>
</div>
@endsection
