@extends('company.layouts.app')

@section('title', 'Resume Writing Services - ' . config('app.name'))
@section('page-title', 'Resume Writing Services & Orders')

@section('content')
<div class="dashboard-widg-bar d-block">
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h4 class="mb-0">Service Packages</h4>
                <small class="text-muted">Offer resume writing and career review services to candidates on {{ $company->name }}.</small>
            </div>
            <a href="{{ route('company.resume-services.create') }}" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-plus me-1"></i> New Service
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Service Title</th>
                            <th>Price</th>
                            <th>Turnaround</th>
                            <th>Status</th>
                            <th width="160">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($services as $service)
                            <tr>
                                <td><strong>{{ $service->title }}</strong></td>
                                <td>{{ $service->currency }} {{ number_format((float) $service->price, 2) }}</td>
                                <td>{{ $service->delivery_days }} days</td>
                                <td><span class="badge bg-{{ $service->is_active ? 'success' : 'secondary' }}">{{ $service->is_active ? 'Active' : 'Paused' }}</span></td>
                                <td>
                                    <a href="{{ route('company.resume-services.edit', $service) }}" class="btn btn-sm btn-warning">Edit</a>
                                    <form action="{{ route('company.resume-services.destroy', $service) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this service?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">No resume writing services configured yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h4 class="mb-0">Candidate Orders Queue</h4>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Candidate</th>
                            <th>Service</th>
                            <th>Uploaded File</th>
                            <th>Status &amp; Delivery</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orders as $order)
                            <tr>
                                <td>
                                    <strong>{{ $order->employee->fullname ?? 'Candidate' }}</strong>
                                    <div class="small text-muted">{{ $order->employee->email ?? '' }}</div>
                                </td>
                                <td>{{ $order->service->title ?? 'Service' }} ({{ number_format((float) $order->amount, 2) }})</td>
                                <td>
                                    @if($order->uploaded_resume_path)
                                        <a href="{{ asset('storage/' . $order->uploaded_resume_path) }}" target="_blank" class="btn btn-sm btn-outline-primary">Download Draft</a>
                                    @else
                                        <span class="text-muted small">No draft uploaded</span>
                                    @endif
                                </td>
                                <td>
                                    <form action="{{ route('company.resume-services.orders.update', $order) }}" method="POST" enctype="multipart/form-data" class="d-flex flex-wrap gap-2 align-items-center">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" class="form-select form-select-sm" style="width: auto;">
                                            @foreach(['pending', 'in_progress', 'completed', 'cancelled'] as $st)
                                                <option value="{{ $st }}" {{ $order->status === $st ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                                            @endforeach
                                        </select>
                                        <input type="file" name="delivered_resume" class="form-control form-control-sm" style="max-width: 210px;" accept=".pdf,.doc,.docx">
                                        <button type="submit" class="btn btn-sm btn-primary">Save</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">No candidate orders placed yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $orders->links() }}</div>
        </div>
    </div>
</div>
@endsection
