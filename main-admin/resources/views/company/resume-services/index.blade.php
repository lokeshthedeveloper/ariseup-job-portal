@extends('company.layouts.app')

@section('title', 'Resume Writing Services - ' . config('app.name'))
@section('page-title', 'Resume Writing Services & Orders')
@section('page-subtitle', 'Offer resume writing packages and fulfill candidate orders for ' . $company->name . '.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('company.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Resume Services</li>
@endsection

@section('page-actions')
    <a href="{{ route('company.resume-services.create') }}" class="btn btn-primary btn-sm">
        <i class="fa-solid fa-plus"></i> New Service
    </a>
@endsection

@section('content')
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0">Service Packages</h5>
        <small class="text-muted">Manage available resume review and crafting tiers shown on <code>/resume-services</code>.</small>
    </div>
    <div class="card-body p-0">
        @if($services->isEmpty())
            @include('company.components.empty-state', [
                'icon' => 'fa-file-pen',
                'title' => 'No resume writing services configured yet',
                'description' => 'Create paid resume review or executive CV packages for candidates.',
                'actionLabel' => 'New Service',
                'actionUrl' => route('company.resume-services.create'),
            ])
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Service Title</th>
                            <th>Price</th>
                            <th>Turnaround</th>
                            <th>Status</th>
                            <th style="width: 170px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($services as $service)
                            <tr>
                                <td class="fw-semibold">{{ $service->title }}</td>
                                <td>{{ $service->currency }} {{ number_format((float) $service->price, 2) }}</td>
                                <td>{{ $service->delivery_days }} days</td>
                                <td>
                                    <span class="{{ $service->is_active ? 'cp-badge-soft-success' : 'cp-badge-soft-secondary' }}">
                                        {{ $service->is_active ? 'Active' : 'Paused' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="{{ route('company.resume-services.edit', $service) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                        <form action="{{ route('company.resume-services.destroy', $service) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this service?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete service">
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
</div>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Candidate Orders Queue</h5>
        <small class="text-muted">Download candidate drafts and upload finished deliverables.</small>
    </div>
    <div class="card-body p-0">
        @if($orders->isEmpty())
            @include('company.components.empty-state', [
                'icon' => 'fa-inbox',
                'title' => 'No candidate orders placed yet',
                'description' => 'Candidate purchases from your portal resume services page will appear here.',
            ])
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Candidate</th>
                            <th>Service</th>
                            <th>Files</th>
                            <th>Status &amp; Delivery</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($orders as $order)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $order->employee->fullname ?? 'Candidate' }}</div>
                                    <div class="small text-muted">{{ $order->employee->email ?? '' }}</div>
                                </td>
                                <td>{{ $order->service->title ?? 'Service' }} ({{ number_format((float) $order->amount, 2) }})</td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        @if($order->uploaded_resume_path)
                                            <a href="{{ asset('storage/' . ltrim($order->uploaded_resume_path, '/')) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">Download Draft</a>
                                        @else
                                            <span class="text-muted small">No draft</span>
                                        @endif
                                        @if($order->delivered_resume_path)
                                            <a href="{{ asset('storage/' . ltrim($order->delivered_resume_path, '/')) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success">Delivered File</a>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    @canFeature('resume_writing_service.manage_orders')
                                        <form action="{{ route('company.resume-services.orders.update', $order) }}" method="POST" enctype="multipart/form-data" class="d-flex flex-wrap gap-2 align-items-center">
                                            @csrf
                                            @method('PATCH')
                                            <select name="status" class="form-select form-select-sm" style="width: auto;">
                                                @foreach(['pending', 'in_progress', 'completed', 'cancelled'] as $st)
                                                    <option value="{{ $st }}" @selected($order->status === $st)>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                                                @endforeach
                                            </select>
                                            <input type="file" name="delivered_resume" class="form-control form-control-sm" style="max-width: 210px;" accept=".pdf,.doc,.docx">
                                            <button type="submit" class="btn btn-sm btn-primary">Save</button>
                                        </form>
                                    @else
                                        <span class="cp-badge-soft-info">{{ ucfirst(str_replace('_', ' ', $order->status)) }}</span>
                                    @endcanFeature
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    @if($orders->hasPages())
        <div class="card-footer bg-white d-flex justify-content-end">{{ $orders->links() }}</div>
    @endif
</div>
@endsection
