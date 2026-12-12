@extends('company.layouts.app')

@section('title', ($service ? 'Edit Resume Service' : 'Create Resume Service') . ' - ' . config('app.name'))
@section('page-title', $service ? 'Edit Resume Service' : 'Create Resume Service')
@section('page-subtitle', 'Configure package turnaround, pricing, and deliverable items.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('company.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('company.resume-services.index') }}">Resume Services</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $service ? 'Edit Service' : 'New Service' }}</li>
@endsection

@section('page-actions')
    <a href="{{ route('company.resume-services.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="fa-solid fa-arrow-left"></i> Back to Services
    </a>
@endsection

@section('content')
<div class="card">
    <div class="card-body p-4">
        <form action="{{ $service ? route('company.resume-services.update', $service) : route('company.resume-services.store') }}" method="POST">
            @csrf
            @if($service) @method('PUT') @endif

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="svc_title" class="form-label">Service Title <span class="text-danger">*</span></label>
                    <input type="text" id="svc_title" name="title" class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $service->title ?? '') }}" required>
                    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-2">
                    <label for="svc_price" class="form-label">Price <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0" id="svc_price" name="price" class="form-control @error('price') is-invalid @enderror" value="{{ old('price', $service->price ?? 0) }}" required>
                    @error('price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-2">
                    <label for="svc_currency" class="form-label">Currency</label>
                    <input type="text" maxlength="3" id="svc_currency" name="currency" class="form-control" value="{{ old('currency', $service->currency ?? 'INR') }}" required>
                </div>
                <div class="col-md-2">
                    <label for="svc_days" class="form-label">Delivery Days</label>
                    <input type="number" min="1" max="90" id="svc_days" name="delivery_days" class="form-control" value="{{ old('delivery_days', $service->delivery_days ?? 3) }}" required>
                </div>
                <div class="col-md-12">
                    <label for="svc_desc" class="form-label">Description</label>
                    <textarea id="svc_desc" name="description" rows="4" class="form-control">{{ old('description', $service->description ?? '') }}</textarea>
                </div>
                <div class="col-md-12">
                    <label for="svc_deliv" class="form-label">Deliverables (one per line)</label>
                    <textarea id="svc_deliv" name="deliverables_text" rows="4" class="form-control">{{ old('deliverables_text', is_array($service?->deliverables) ? implode("\n", $service->deliverables) : '') }}</textarea>
                </div>
                <div class="col-md-12">
                    <div class="form-check">
                        <input type="checkbox" name="is_active" value="1" class="form-check-input" id="is_active" @checked(old('is_active', $service->is_active ?? true))>
                        <label class="form-check-label" for="is_active">Active</label>
                    </div>
                </div>
            </div>

            <div class="mt-4 d-flex justify-content-between border-top pt-3">
                <a href="{{ route('company.resume-services.index') }}" class="btn btn-outline-secondary">Back</a>
                <button type="submit" class="btn btn-primary">{{ $service ? 'Save Service' : 'Create Service' }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
