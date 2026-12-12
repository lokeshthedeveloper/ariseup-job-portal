@extends('company.layouts.app')

@section('title', 'Pricing List - ' . config('app.name'))
@section('page-title', 'Pricing List Showcase')
@section('page-subtitle', 'Configure public pricing cards displayed on ' . $company->name . '/pricing.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('company.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Pricing List</li>
@endsection

@section('page-actions')
    <a href="{{ route('company.pricing.create') }}" class="btn btn-primary btn-sm">
        <i class="fa-solid fa-plus"></i> Add Pricing Card
    </a>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Pricing Packages</h5>
        <small class="text-muted">Manage pricing tiers by portal audience (employer, candidate, referral).</small>
    </div>
    <div class="card-body p-0">
        @if($items->isEmpty())
            @include('company.components.empty-state', [
                'icon' => 'fa-tags',
                'title' => 'No pricing cards configured yet',
                'description' => 'Create transparent plans to display on your public pricing page.',
                'actionLabel' => 'Add Pricing Card',
                'actionUrl' => route('company.pricing.create'),
            ])
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Plan Name</th>
                            <th>Audience</th>
                            <th>Price</th>
                            <th>Cycle</th>
                            <th>Status</th>
                            <th style="width: 170px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($items as $item)
                            <tr>
                                <td>
                                    <strong>{{ $item->name }}</strong>
                                    @if($item->badge_text)
                                        <span class="cp-badge-soft-info ms-1">{{ $item->badge_text }}</span>
                                    @endif
                                </td>
                                <td><span class="cp-badge-soft-primary">{{ ucfirst($item->audience) }}</span></td>
                                <td class="fw-semibold">{{ $item->currency }} {{ number_format((float) $item->price, 2) }}</td>
                                <td>{{ ucfirst(str_replace('_', ' ', $item->billing_cycle)) }}</td>
                                <td>
                                    <span class="{{ $item->is_active ? 'cp-badge-soft-success' : 'cp-badge-soft-secondary' }}">
                                        {{ $item->is_active ? 'Active' : 'Hidden' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="{{ route('company.pricing.edit', $item) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                        <form action="{{ route('company.pricing.destroy', $item) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this pricing plan?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete pricing card">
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
    @if($items->hasPages())
        <div class="card-footer bg-white d-flex justify-content-end">{{ $items->links() }}</div>
    @endif
</div>
@endsection
